# API – AI Chat Triage (Mobile Integration)

This document describes how to integrate the AI Chat Triage API into a mobile frontend.

## Overview

- Authentication: Bearer token (Laravel Sanctum)
- Stateful chat sessions: client sends/keeps a `session_id` (UUID string)
- Two ways to route doctors:
  - Auto triage: server returns `triage` when it determines enough info
  - Manual triage: user taps **Find Doctor** to force routing even if auto triage is not ready

Note on long chats:
- The backend sends only the most recent N messages as LLM context (`CAREQUEUE_CHAT_HISTORY_LIMIT`, default `20` messages ≈ `10` back-and-forth turns).
- If a chat goes beyond this, older context can drop off and the assistant may repeat earlier questions/replies.
- If you see the conversation “restart”, also verify the mobile app is reusing the same `session_id` for the session.

The AI model is used for:
- generating the assistant reply
- extracting structured symptoms (`extracted_symptoms`)

Doctor specialty selection + capacity filtering is deterministic on the backend.

The backend also uses the authenticated patient's record as context for the LLM (e.g. name, age, gender, and recent consultations). This helps the assistant ask better clarifying questions.

Age also affects fallback routing when no specialty matches:
- Adults → fallback specialization is `Internal Medicine`
- Minors (<= 17) → fallback specialization is `Pediatrics`

## Base URL

Use your API base URL, e.g.

- `https://your-domain.com/api`

## Authentication

All chat triage endpoints require:

- `Authorization: Bearer <token>`
- `Accept: application/json`

### Login / Register

If your mobile app doesn’t yet have auth implemented, use these endpoints first:

- `POST /api/auth/register`
- `POST /api/auth/login`

Both return a Sanctum token to use as the Bearer token.

## Endpoints

### 1) Send a chat message

`POST /api/chat/message`

Use this for every user message. The server will:
- persist the user message
- call the LLM
- persist the assistant message
- accumulate symptoms into the conversation
- optionally auto-trigger triage + doctor matching

#### Request body

- `session_id` (string | nullable): reuse the same value for a single chat session
- `message` (string): the user’s message
- `find_doctor` (boolean | optional): if `true`, forces routing immediately

Example:

```json
{
  "session_id": "a88f8ead-80d9-42c6-b1f2-44009f6b626a",
  "message": "I have fever, cough, and sore throat for 2 days.",
  "find_doctor": false
}
```

If `session_id` is omitted or null, the server creates a new session.

#### Response

```json
{
  "session_id": "a88f8ead-80d9-42c6-b1f2-44009f6b626a",
  "conversation_id": 3,
  "reply": "...",
  "extracted_symptoms": ["fever", "cough", "sore throat"],
  "collected_symptoms": ["fever", "cough", "sore throat"],
  "confidence_score": 0.8,
  "is_ready_for_triage": false,
  "triage": null
}
```

##### Field notes

- `reply`: assistant message to render in the chat UI
- `extracted_symptoms`: symptoms extracted from *this turn* (may be empty)
- `collected_symptoms`: accumulated symptoms for the whole session (source of truth for routing)
- `confidence_score`: rolling max confidence for the session (0–1)
- `is_ready_for_triage`: indicates whether routing was triggered (auto or manual)
- `triage`: present only if routing occurred

#### When `triage` is present

```json
{
  "triage": {
    "triage_event_id": 12,
    "matched_specialties": [
      {
        "name": "Pulmonology",
        "score": 0.82,
        "specialization_id": 5
      }
    ],
    "fallback_used": false,
    "recommended_doctors": [
      {
        "doctor_id": 10,
        "full_name": "Dr. Jane Doe",
        "specialization": {
          "id": 5,
          "name": "Pulmonology"
        },
        "hospital": {
          "id": 2,
          "name": "Sacred Heart Hospital"
        },
        "schedules": [
          {
            "id": 33,
            "day_of_week": 1,
            "start_time": "09:00:00",
            "end_time": "12:00:00",
            "max_patients": 10
          }
        ]
      }
    ]
  }
}
```

Notes:
- The API returns ALL doctors matching the chosen specialties, excluding doctors who are fully booked for today.
- “Fully booked today” means: `booked_today >= capacity_today`.
  - `capacity_today` is computed from today’s schedules (`doctor_schedules.max_patients`) for the current day-of-week.

### 2) Manual Find Doctor (without sending a new message)

`POST /api/chat/find-doctor`

Use this when the user taps **Find Doctor** even if the chat has not reached the auto-triage threshold.

#### Request body

```json
{
  "session_id": "a88f8ead-80d9-42c6-b1f2-44009f6b626a"
}
```

#### Response

Returns the same `triage` structure as `/api/chat/message` when triage is triggered.

## Mobile client flow (recommended)

### A) Start a new session

1. Set `session_id = null` for the first request (or generate one client-side).
2. Call `POST /api/chat/message`.
3. Store the returned `session_id` and reuse it for all messages in the same chat.

### B) Continue a session

For each user message:

1. Call `POST /api/chat/message` with the same `session_id`.
2. Render `reply` as the assistant message.
3. If `triage` is returned, navigate to your doctor list screen using `triage.recommended_doctors`.

### C) Find Doctor button

If the user wants doctors before auto-triage triggers:

Option 1 (recommended):
- Call `POST /api/chat/find-doctor` with the same `session_id`.

Option 2:
- Call `POST /api/chat/message` with `find_doctor: true` and an empty/placeholder message.
  - Prefer Option 1 to avoid storing an artificial user message.

## Language behavior

- Users may chat in Filipino or other languages.
- The assistant reply will follow the user’s language.
- `extracted_symptoms` are normalized to English (to match backend deterministic specialty keyword routing).

## Error handling

Common responses:

- `401 Unauthorized`: missing/invalid Bearer token
- `403 Forbidden`: authenticated user is not a patient
- `422 Unprocessable Entity`: request validation failed (missing `message`, invalid types, etc.)
- `500`: unexpected server error (should be rare)

If the LLM provider is slow/unavailable, the server may return a fallback reply and `extracted_symptoms` may be empty for that turn.

## Debugging tips (backend)

If you’re testing and `extracted_symptoms` is always empty:

- Check `storage/logs/laravel.log` for LLM timeout or parse warnings.
- Inspect the assistant `AiMessage.raw_payload` in the database for the raw LLM response.

## Quick Postman/cURL example

```bash
curl -X POST "https://your-domain.com/api/chat/message" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"session_id":null,"message":"Nilalagnat ako at inuubo ng 2 araw."}'
```
