# AI Triage Workflow — Client Guide (Source of Truth)

**Document Type:** System Explanation (Client / Panel Defense Guide)  
**System:** CareQueue — AI-Powered Patient Triage (Baymax)  
**Version:** 1.1  
**Date:** May 2026

---

## 1) What This Feature Does (in plain terms)

The AI Triage feature is a chat assistant named **Baymax** that helps patients describe symptoms and then **routes them to appropriate doctors**.

Important framing for panelists:

- Baymax is **not a diagnostic tool**.
- Baymax’s AI role is limited to: (1) asking clarifying questions, (2) extracting symptom phrases, and (3) signaling readiness for routing.
- **Routing (specialty matching + doctor ranking) is deterministic backend logic**, not “AI magic”.

This design makes it easier to defend:

- Safety: no disease claims, no medication prescriptions
- Auditability: triage events are stored and traceable
- Predictability: keyword-based routing + explicit scoring

---

## 2) Architecture (how the pieces fit)

### 2.1 High-level components

1. **Mobile/Web Client** — chat UI and “Find Doctor” button
2. **CareQueue API (Laravel)** — the orchestration layer and the “source of truth” state store
3. **LLM Provider (OpenAI/OpenRouter compatible)** — generates assistant reply + extracts symptoms in JSON
4. **Database** — stores conversations, messages, symptoms, and triage events

### 2.2 Backend responsibility split (key idea)

- **AI (LLM):** language understanding + symptom extraction + “ready?” hint
- **Backend code:** symptom accumulation, auto-trigger rules, specialty mapping, doctor matching, event logging

### 2.3 Sequence diagram (actual runtime)

```mermaid
sequenceDiagram
        participant Client
        participant API as CareQueue API
        participant DB as Database
        participant LLM as LLM Provider

        Client->>API: POST /api/chat/message {session_id?, message, find_doctor?}
        API->>DB: upsert AiConversation (patient_id + session_id)
        API->>DB: insert AiMessage(sender=user)
        API->>DB: load recent AiMessage history (limit N)
        API->>LLM: chat.completions (system prompt + patient context + history)
        LLM-->>API: JSON {reply, extracted_symptoms[], extraction_confidence, llm_ready_for_triage}
        API->>API: accumulate + dedupe symptoms (synonyms)
        API->>DB: update AiConversation(collected_symptoms, confidence_score, is_ready_for_triage)

        alt triage triggered (manual OR auto)
                API->>API: match specialties (keyword map; optional LLM fallback)
                API->>API: recommend doctors (capacity + queue + schedules)
                API->>DB: insert AiTriageEvent (audit)
        end

        API->>DB: insert AiMessage(sender=assistant, raw_payload)
        API-->>Client: reply + collected_symptoms + triage? payload
```

---

## 3) API Entry Points (where the workflow starts)

These are the production endpoints the client uses:

- `POST /api/chat/message`
    - Stores the user message
    - Calls the LLM
    - Extracts symptoms
    - Potentially triggers triage
- `POST /api/chat/find-doctor`
    - **Manual triage** without storing a new user message

Routes:

- `routes/api.php` (chat routes)

Controller:

- `app/Http/Controllers/Api/Chat/ChatMessageController.php`

Validation:

- `app/Http/Requests/Chat/ChatMessageRequest.php`
- `app/Http/Requests/Chat/ChatFindDoctorRequest.php`

Integration details for mobile developers are also documented in:

- `docs/md/api-ai-chat-triage.md`

---

## 4) The Full Workflow — Step-by-Step (matches code)

This section describes what happens when the user sends a message to Baymax.

### Step 1 — Auth + patient guard

- Chat endpoints are protected by `auth:sanctum`.
- Only users with an associated `Patient` record may use AI triage.

Source of truth:

- `routes/api.php`
- `app/Services/Chat/ChatOrchestrator.php` (patient guard)

### Step 2 — Conversation session is created or reused

- The client sends a `session_id` (string) to keep one continuous chat.
- If `session_id` is missing, the server generates a UUID.

Source of truth:

- `app/Services/Chat/ChatOrchestrator.php` (`handle()`)
- DB: `ai_conversations.session_id`

### Step 3 — Messages are persisted

- The user’s message is stored in `ai_messages` with `sender = user`.
- The system loads the most recent `N` messages as the LLM history context.

Source of truth:

- `app/Services/Chat/ChatOrchestrator.php` (create user `AiMessage`, load history)
- Config: `config/carequeue.php` → `chat.history_limit`

### Step 4 — Patient context is built (name/age/gender + last 3 appointments)

Before calling the LLM, the backend builds “patient context”:

- Name, age, gender
- Last 3 appointments (date + doctor specialization + status)

This context is for *better questioning*, not for display.

Source of truth:

- `app/Services/Chat/ChatOrchestrator.php` (`buildPatientContext()`)

### Step 5 — LLM is called to produce reply + extracted symptoms (JSON)

The LLM is asked to return a strict JSON object with:

```json
{
    "reply": "string",
    "extracted_symptoms": ["string"],
    "extraction_confidence": 0.0,
    "llm_ready_for_triage": false
}
```

Key LLM behavioral rules enforced by the system prompt:

- Reply in the user’s language.
- Extracted symptoms must be **English** symptom phrases.
- No diagnosis; no prescriptions.
- If the message is non-medical, the assistant must reply with a fixed deflection string.
- Handle emotional vs physical complaints carefully (extract psychological symptom if explicitly emotional).

Source of truth:

- `app/Services/Chat/Llm/BaymaxLlmService.php` (`systemPrompt()` + JSON schema)
- Provider config: `config/services.php` → `openai.*`

Important note (for defense):

- There is **no separate deterministic “medical or not” gate** in the backend flow before the LLM call.
    - The “stay medical / deflect non-medical” behavior is enforced via the LLM system prompt.
    - A `looksMedical()` helper exists but is not currently used to short-circuit calls.

### Step 6 — Symptoms are accumulated across turns (dedupe + synonyms)

The system stores symptoms across turns inside the conversation:

- Existing symptoms: `ai_conversations.collected_symptoms`
- Incoming symptoms: `llmResult.extracted_symptoms`
- Accumulation behavior:
    - normalize: lowercase + trimmed + collapse spaces
    - apply synonym mapping (e.g., `sob` → `shortness of breath`)
    - de-duplicate

Source of truth:

- `app/Services/Chat/Triage/SymptomAccumulator.php`
- Config synonyms: `config/carequeue.php` → `triage.symptom_synonyms`

### Step 7 — Conversation confidence score is updated (rolling max)

The LLM returns an `extraction_confidence` value in the range **0.0–1.0**.

CareQueue stores a **rolling maximum** of confidence for the session:

```text
conversation.confidence_score = max(previous_confidence_score, extraction_confidence)
```

This means confidence does not “average”; it captures the best-known extraction clarity so far.

Source of truth:

- `app/Services/Chat/ChatOrchestrator.php` (`confidence_score` update)

### Step 8 — Auto-trigger decision (exact rules)

The backend decides triage readiness with these rules:

1) **Manual trigger:** `find_doctor = true` (or `POST /api/chat/find-doctor`) always triggers.

2) **Automatic trigger:**

- If `symptom_count >= auto_min_symptoms` AND `confidence_score >= auto_confidence_threshold` → ready
- Otherwise, if LLM says `llm_ready_for_triage = true`, the backend still requires **at least 1 symptom**

Defaults:

- `auto_min_symptoms = 3`
- `auto_confidence_threshold = 0.70` (meaning 70%)

Source of truth:

- `app/Services/Chat/ChatOrchestrator.php` (`shouldAutoTriage()`)
- Config: `config/carequeue.php` → `triage.auto_min_symptoms`, `triage.auto_confidence_threshold`

### Step 9 — Specialty Matching Engine runs (deterministic)

When triage triggers, the backend matches the accumulated symptoms to specialties.

Primary mechanism (default):

- deterministic keyword matching using `config('carequeue.triage.specialty_keywords')`
- score per specialty is `hits / keyword_count`
- take the top `max_specialties` (default 3)

Optional fallback (disabled by default):

- if deterministic matching finds nothing, optionally ask the LLM to choose from the DB specialization list

Age-aware fallback (always applied if still no match):

- Adults → fallback specialization name defaults to `Internal Medicine`
- Minors (<= 17) → fallback specialization name defaults to `Pediatrics`

Source of truth:

- `app/Services/Chat/Triage/DeterministicTriageEngine.php`
- `app/Services/Chat/Triage/SpecializationResolver.php`
- Config: `config/carequeue.php` → `triage.*`

### Step 10 — Doctor matching and ranking

Doctors are selected and ranked using database rules:

- Filter by specialization IDs (the matched specialties)
- Exclude doctors with **no active schedules**
- Compute `capacity_today` from schedules for today’s day-of-week (`sum(max_patients)`)
- Compute `queue_length` from today’s appointments in statuses: `pending|approved|arrived|waiting`
- Mark `available_today` when `queue_length < capacity_today`
- Calculate final ranking score:
    - `final_score = match_score + status_weight + availability_weight - queue_penalty`
    - `status_weight = 0.10` if doctor status is `IN`
    - `availability_weight = 0.15` if available today
    - `queue_penalty = 0.02 * queue_length`
- Sort:
    1) available today first
    2) higher `final_score` next

Source of truth:

- `app/Services/Chat/Triage/DoctorMatcher.php`

### Step 11 — Audit logging (Triage Event)

Each time triage runs, a record is written for audit and reporting:

- symptoms used
- matched specialties
- fallback used or not
- recommended doctors
- manual vs auto trigger reason

Source of truth:

- `app/Models/AiTriageEvent.php`
- `app/Services/Chat/ChatOrchestrator.php` (creates event)

### Step 12 — Assistant reply is stored and response is returned

The assistant reply is stored as an `ai_messages` row:

- `sender = assistant`
- `content = reply`
- `raw_payload = LLM provider raw response` (when available)

Then the API returns:

- `reply`
- `extracted_symptoms` (this turn)
- `collected_symptoms` (whole session)
- `confidence_score` (0.0–1.0)
- `triage` payload only when triage triggered

Source of truth:

- `app/Services/Chat/ChatOrchestrator.php` (assistant message + return payload)

---

## 5) Data Model (what is stored in the DB)

### Tables

**A) ai_conversations** — one row per chat session (per patient)

- `patient_id`
- `session_id` (unique per patient)
- `collected_symptoms` (json array)
- `confidence_score` (decimal, 0.0–1.0)
- `is_ready_for_triage` (boolean)
- `last_triaged_at`

**B) ai_messages** — every user/assistant chat turn

- `conversation_id`
- `sender` (`user|assistant|system`)
- `content`
- `raw_payload` (json, optional)

**C) ai_triage_events** — audit trail of each routing event

- `patient_id`
- `conversation_id` (nullable)
- `symptoms` (json array)
- `trigger_reason` (`auto|manual`)
- `matched_specializations` (json)
- `fallback_used` (boolean)
- `predicted_specialization_id`
- `confidence` (decimal)
- `recommended_doctor_ids` (json array)

Migrations:

- `database/migrations/2026_04_26_080006_create_ai_tables.php`
- `database/migrations/2026_05_08_120000_add_session_and_state_to_ai_conversations.php`
- `database/migrations/2026_05_08_120001_extend_ai_triage_events_for_conversations.php`
- `database/migrations/2026_05_08_120002_adjust_ai_conversations_session_unique.php`

---

## 6) Source of Truth — File Map (what to cite in reviews/panels)

If a panelist asks “where is that implemented?”, these are the go-to files:

**API entry**

- `routes/api.php` (chat routes)
- `app/Http/Controllers/Api/Chat/ChatMessageController.php`

**Orchestration (main brain)**

- `app/Services/Chat/ChatOrchestrator.php`
    - `handle()` (normal chat turn)
    - `findDoctor()` (manual routing without new user message)

**LLM integration (Baymax)**

- `app/Services/Chat/Llm/BaymaxLlmService.php`
    - system prompt, JSON parsing, fallbacks

**Symptom & triage engines**

- `app/Services/Chat/Triage/SymptomAccumulator.php` (normalize + dedupe + synonyms)
- `app/Services/Chat/Triage/DeterministicTriageEngine.php` (specialty scoring)
- `app/Services/Chat/Triage/SpecializationResolver.php` (DB resolution + aliases)
- `app/Services/Chat/Triage/DoctorMatcher.php` (capacity + ranking)

**DB models**

- `app/Models/AiConversation.php`
- `app/Models/AiMessage.php`
- `app/Models/AiTriageEvent.php`

**Configuration knobs**

- `config/carequeue.php` (thresholds, keywords, synonyms, fallbacks)
- `config/services.php` (`openai.api_key`, `openai.model`, `openai.base_url`)

---

## 7) Key Safeguards (how we defend safety + responsibility)

Safeguards that are explicitly implemented by design:

- **No diagnoses / no prescriptions**: enforced in the LLM system prompt.
- **Emergency escalation**: the LLM is instructed to recommend emergency services when symptoms suggest an emergency.
- **Emotional vs physical**: explicit extraction rule prevents “figurative heart pain” being treated as cardiac pain.
- **Deterministic routing**: specialty match and doctor ranking are code-based and inspectable.
- **Audit trail**: every routing decision can be reviewed through `ai_triage_events`.

---

## 8) Glossary (terms used in meetings)

| Term | Meaning |
|---|---|
| **Session ID** | A client-held string to continue one conversation across turns (`ai_conversations.session_id`). |
| **Conversation** | Server-side persisted state (symptoms + confidence) keyed by patient + session_id. |
| **Extracted symptoms** | Symptoms from the current LLM turn (may be empty). |
| **Collected symptoms** | Deduped, accumulated symptom list for the whole session (used for routing). |
| **Confidence score** | 0.0–1.0 extraction confidence; stored as a rolling max. |
| **Auto trigger** | Routing when thresholds are met OR LLM signals readiness (with at least 1 symptom). |
| **Manual trigger** | User taps “Find Doctor” (or client calls `POST /api/chat/find-doctor`). |
| **Triage event** | Audit record of routing inputs and outputs (`ai_triage_events`). |
