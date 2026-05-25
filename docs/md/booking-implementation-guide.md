# Booking Implementation Guide (Manual + AI)

This guide describes the **frontend booking flow** against the CareQueue backend API.

- Manual booking = user filters/searches doctors and books an appointment.
- AI booking = user chats with AI and books from recommended doctors.

> All endpoints below are under the `/api` prefix.

---

## Prerequisites

### Authentication

All endpoints in this guide are protected by **Sanctum** (`auth:sanctum`). Your frontend must send a valid authenticated session/token.

### Permissions / RBAC

The authenticated user must have the permissions required by each endpoint.

Typical booking-related permissions:

- `hospitals.view` (load hospitals)
- `specializations.view` (load specializations)
- `doctors.view` (list doctors)
- `schedules.view` (read schedules)
- `appointments.create` (book an appointment)

If your booking UI is for patients, ensure the patient role is granted the above, otherwise requests will return **403**.

---

## A) Manual booking flow

### Step 1 — Load filters (dropdowns)

#### Hospitals

`GET /api/hospitals`

Query params (optional):
- `per_page` (int, max 100)
- `q` (string, search by name)
- `type` (string, if your data models use it)

#### Specializations

`GET /api/specializations`

Query params (optional):
- `per_page` (int, max 100)
- `q` (string, search by name)

---

### Step 2 — List only available doctors (doctor list page)

Use:

`GET /api/doctors/available`

This endpoint is intended for the **manual booking** UI.

#### Availability definition (backend rule)

A doctor is considered **available** for the requested date when:

- Doctor has at least one **active schedule** for that date’s day-of-week
- Doctor has remaining capacity: `capacity > queue_length`
  - `capacity` = sum of schedule `max_patients` for that day-of-week
  - `queue_length` = count of appointments on that date with status in:
    - `pending`, `approved`, `arrived`, `waiting`

#### Query params

All optional unless otherwise stated:

- `date` — `YYYY-MM-DD` (defaults to today if omitted)
- `hospital_id` — integer
- `specialization_id` — integer
- `office_id` — integer
- `q` — string search (first_name / last_name / code)
- `per_page` — integer (default 15, max 100)

#### Response

- Paginated doctors list (same general shape as `GET /api/doctors`)
- Each row includes extra computed fields:
  - `capacity`
  - `queue_length`

Frontend tips:
- Remaining slots can be displayed as: `capacity - queue_length`.
- Pass `date` from the booking UI’s selected date to ensure the list matches what the user is booking.

---

### Step 3 — User selects a doctor → load that doctor’s schedules

Use:

`GET /api/doctors/{doctor_id}/schedules`

Recommended query params:
- `is_active=true` (to fetch only active schedules)

Notes:
- This returns schedules across the week.
- On the frontend, filter schedules to the selected booking date’s `day_of_week` if you only want to show that day.

Alternative schedule endpoint (calendar-style):

`GET /api/schedules?doctor_id={doctor_id}&is_active=true`

---

### Step 4 — Select appointment date + time

Backend expects:

- `appointment_date`: `YYYY-MM-DD`
- `appointment_time`: `HH:mm:ss`

Common pattern:
- Use the schedule’s `start_time` as the `appointment_time`.

> If your UI wants multiple slots inside a schedule window (e.g., 15-min slots), that is a separate feature: the backend currently stores a single time per appointment and does not generate sub-slots.

---

### Step 5 — Create the appointment

`POST /api/appointments`

Two common payload patterns:

#### A) Existing patient record

```json
{
  "patient_id": 123,
  "patient_type": "existing",
  "doctor_id": 10,
  "appointment_date": "2026-05-19",
  "appointment_time": "09:00:00",
  "condition_notes": "optional",
  "note": "optional"
}
```

#### B) Walk-in / new patient (no `patient_id`)

```json
{
  "patient_type": "new",
  "first_name": "Maria",
  "last_name": "Santos",
  "middle_name": null,
  "name_extension": null,
  "gender": "Female",
  "date_of_birth": "1990-03-15",
  "age": 36,
  "religion": "Roman Catholic",
  "landline": null,
  "mobile": "09171234567",
  "email": "maria.santos@example.com",
  "doctor_id": 10,
  "appointment_date": "2026-05-19",
  "appointment_time": "09:00:00",
  "condition_notes": "optional",
  "note": "optional"
}
```

Expected behavior:
- The created appointment starts at `status = pending`.
- Response is `201` with `{ "data": ... }`.

---

## B) AI-assisted booking flow

The AI flow is separate from manual booking and uses the chat endpoints.

### Step 1 — Send chat messages

`POST /api/chat/message`

Typical fields:
- `session_id` (string)
- `message` (string)
- `find_doctor` (boolean, optional)

### Step 2 — Force doctor recommendation (optional)

`POST /api/chat/find-doctor`

Body:
- `session_id` (string)

### Step 3 — User chooses a recommended doctor

Once you have a `doctor_id` from the AI response:

- Load schedules: `GET /api/doctors/{doctor_id}/schedules?is_active=true`
- Book: `POST /api/appointments` (same as manual)

---

## Recommended page wiring (minimal)

### Manual booking page

1. Load hospitals + specializations
2. On filter/date/search change → call:
   - `GET /api/doctors/available?date=...&hospital_id=...&specialization_id=...&q=...`
3. On doctor click → call:
   - `GET /api/doctors/{id}/schedules?is_active=true`
4. On confirm → call:
   - `POST /api/appointments`

### AI booking page

1. Chat loop via `/api/chat/message`
2. If needed call `/api/chat/find-doctor`
3. User selects a doctor
4. Load schedules + book appointment

---

## Troubleshooting

- **403 Forbidden**: missing permission(s) for the authenticated user.
- **422 Validation error**:
  - Invalid `date` format (use `YYYY-MM-DD`)
  - Missing required fields for booking
- **No doctors returned**:
  - `date` has no schedules for that day-of-week
  - capacity is fully used (queue length >= capacity)
