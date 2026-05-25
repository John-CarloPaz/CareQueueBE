# CareQueue – Appointments Integration Guide

> **Scope:** Appointments, Patient Search.
> Notifications are handled separately via Pusher (see `api-notifications.md` when available).

---

## Base configuration

```
Base URL : http://localhost:8000
Prefix   : /api
Auth     : Laravel Sanctum – Bearer token
```

### Required headers (all protected endpoints)

```
Authorization: Bearer <token>
Accept:        application/json
Content-Type:  application/json
```

---

## Permissions required (by role)

| Role        | Appointment actions                             |
|-------------|-------------------------------------------------|
| `super_admin` | All                                           |
| `admin`       | view, create, edit (approve/cancel), delete   |
| `doctor`      | view, edit (arrived/cancel/completed)         |

---

## Appointment object shape

Every appointment endpoint returns this flat shape:

```json
{
  "id": 42,
  "appointment_id": "APT-00042",
  "patient_id": 10,
  "doctor_id": 3,
  "patient_type": "existing",
  "first_name": "Maria",
  "last_name": "Santos",
  "middle_name": "Cruz",
  "name_extension": null,
  "gender": "Female",
  "date_of_birth": "1990-03-15",
  "age": 34,
  "religion": "Catholic",
  "landline": null,
  "mobile": "09171234567",
  "email": "maria.santos@example.com",
  "doctor": "Dr. Juan Dela Cruz",
  "appointment_date": "2026-05-10",
  "appointment_time": "09:00:00",
  "condition_notes": "Recurring chest pain",
  "note": "Follow-up after ECG",
  "guardian_mobile": null,
  "guardian_email": null,
  "status": "pending",
  "created_at": "2026-05-03T08:00:00.000000Z",
  "updated_at": "2026-05-03T08:00:00.000000Z"
}
```

> **`doctor`** is a display-only string derived from the doctor record.
> The actual FK stored and sent is **`doctor_id`** (integer).

> **`appointment_id`** (e.g. `"APT-00042"`) is the human-readable code.
> The numeric `id` is the primary key used in route parameters.

### Status lifecycle

```
pending → approved → arrived → completed
           ↓            ↓           ↓
        cancelled    cancelled  (terminal)
```

---

## 1 · List appointments

### `GET /api/appointments`

Used by **All Appointments** and **Queue** screens.

**Query params**

| Param | Type | Notes |
|---|---|---|
| `doctor_id` | integer (optional) | Filter by doctor's numeric ID |
| `date` | `YYYY-MM-DD` (optional) | Filter by appointment date. Queue screen passes today's date. |
| `status` | string (optional) | `pending` \| `approved` \| `arrived` \| `cancelled` \| `completed` |

> Maximum 500 records per response. Always pass `?date` in production to
> keep payloads small.

**Success `200`** – plain array:

```json
[
  {
    "id": 42,
    "appointment_id": "APT-00042",
    "patient_id": 10,
    "doctor_id": 3,
    "patient_type": "existing",
    "first_name": "Maria",
    "last_name": "Santos",
    "mobile": "09171234567",
    "doctor": "Dr. Juan Dela Cruz",
    "appointment_date": "2026-05-10",
    "appointment_time": "09:00:00",
    "status": "approved",
    "condition_notes": "Chest pain",
    "note": null,
    "created_at": "2026-05-03T08:00:00.000000Z",
    "updated_at": "2026-05-03T08:00:00.000000Z"
  }
]
```

---

## 2 · Book appointment

### `POST /api/appointments`

Used by **Book Appointment** screen.

**Required fields:** `doctor_id`, `first_name`, `last_name`,
`appointment_date`, `appointment_time`.

**Full request body**

```json
{
  "doctor_id": 3,
  "patient_id": 10,
  "patient_type": "existing",
  "first_name": "Maria",
  "last_name": "Santos",
  "middle_name": "Cruz",
  "name_extension": null,
  "gender": "Female",
  "date_of_birth": "1990-03-15",
  "age": 34,
  "religion": "Catholic",
  "landline": null,
  "mobile": "09171234567",
  "email": "maria.santos@example.com",
  "guardian_mobile": null,
  "guardian_email": null,
  "appointment_date": "2026-05-10",
  "appointment_time": "09:00:00",
  "condition_notes": "Recurring chest pain",
  "note": "Follow-up after ECG"
}
```

> **Minors:** If the patient's age is **under 17**, you must provide at least one guardian contact field:
> - `guardian_mobile` (string) OR
> - `guardian_email` (email)

> **Walk-ins / new patients:** Omit `patient_id` (or send `null`).
> The backend creates a `Patient` record automatically from the demographic
> fields. `patient_type` defaults to `"new"`.
>
> **Existing patients:** Include `patient_id`. The backend links to the
> existing record; demographic fields in the payload are still validated but
> not used to update the patient.
>
> **`appointment_time`** accepts both `"HH:MM"` and `"HH:MM:SS"`.
> The backend normalises to `"HH:MM:SS"` before saving.

**Success `201`**

If the patient is **under 18**, the response also includes a top-level `message` reminding that a guardian is required on the appointment day.

```json
{
  "message": "Patients under 18 must be accompanied by a guardian on the day of the appointment.",
  "data": {
    "id": 43,
    "appointment_id": "APT-00043",
    "patient_id": 10,
    "doctor_id": 3,
    "patient_type": "existing",
    "first_name": "Maria",
    "last_name": "Santos",
    "doctor": "Dr. Juan Dela Cruz",
    "appointment_date": "2026-05-10",
    "appointment_time": "09:00:00",
    "status": "pending",
    "created_at": "2026-05-03T09:00:00.000000Z",
    "updated_at": "2026-05-03T09:00:00.000000Z"
  }
}
```

**Error `422`** (validation)

```json
{
  "message": "The first name field is required.",
  "errors": {
    "first_name": ["The first name field is required."]
  }
}
```

If minor guardian contact is missing, you may receive:

```json
{
  "message": "The guardian contact number or email is required for patients under 17.",
  "errors": {
    "guardian_contact": ["Guardian contact number or email is required for patients under 17."]
  }
}
```

---

## 3 · Get single appointment

### `GET /api/appointments/{id}`

`{id}` is the numeric primary key.

**Success `200`**

```json
{
  "data": { /* full appointment object — see shape above */ }
}
```

---

## 4 · Update appointment details

### `PUT /api/appointments/{id}`

Updates schedule or notes. **Does not change status** — use endpoint 5 for that.

**Request body (all fields optional)**

```json
{
  "doctor_id": 3,
  "appointment_date": "2026-05-12",
  "appointment_time": "10:00:00",
  "condition_notes": "Updated notes",
  "note": "Rescheduled"
}
```

**Success `200`**

```json
{
  "data": { /* full appointment object */ }
}
```

---

## 5 · Update appointment status

### `PUT /api/appointments/{id}/status`

Used by **All Appointments** (approve / cancel) and **Queue**
(arrived / completed / cancel).

**Request body**

```json
{ "status": "approved" }
```

**Allowed transitions by role**

| From | To | Who |
|---|---|---|
| `pending` | `approved` | admin, super_admin |
| `pending` | `cancelled` | admin, super_admin |
| `approved` | `arrived` | admin, super_admin, doctor |
| `approved` | `cancelled` | admin, super_admin, doctor |
| `arrived` | `completed` | doctor, super_admin |

**Success `200`**

```json
{
  "data": {
    "id": 42,
    "status": "approved",
    "updated_at": "2026-05-03T10:00:00.000000Z"
  }
}
```

**Error `422`** (invalid transition)

```json
{
  "message": "Invalid status transition from 'completed' to 'pending'."
}
```

---

## 6 · Delete appointment

### `DELETE /api/appointments/{id}`

**Success `204`** (empty body)

---

## 7 · Patient search

### `GET /api/patients/search`

Used by **Book Appointment** "Look up existing patient" panel.
Returns a plain array (max 20 results). Requires `permission:patients.view`.
Minimum 2 characters required for `q`.

**Query param:** `q` — searches `first_name`, `last_name`, `mobile`.

**Success `200`**

```json
[
  {
    "id": 10,
    "first_name": "Maria",
    "last_name": "Santos",
    "middle_name": "Cruz",
    "name_extension": null,
    "gender": "Female",
    "date_of_birth": "1990-03-15",
    "age": 34,
    "religion": "Catholic",
    "landline": null,
    "mobile": "09171234567",
    "email": "maria.santos@example.com"
  }
]
```

> When the admin selects a result, store `id` as `patient_id` in the
> booking payload and pre-fill all demographic fields from this response.

---

## Axios helpers

```ts
import { api } from '@/api/http'

// ── Appointments ──────────────────────────────────────────────────────────────

export async function listAppointments(params: {
  doctor_id?: number
  date?: string        // YYYY-MM-DD
  status?: string
} = {}) {
  const { data } = await api.get('/appointments', {
    params: {
      doctor_id: params.doctor_id ?? undefined,
      date:      params.date      ?? undefined,
      status:    params.status    ?? undefined,
    },
  })
  return Array.isArray(data) ? data : (data.data ?? [])
}

export async function bookAppointment(payload: Record<string, unknown>) {
  const { data } = await api.post('/appointments', payload)

  // Response may include a top-level `message` for minors.
  return {
    message: data.message ?? null,
    data: data.data ?? data,
  }
}

export async function getAppointment(id: number) {
  const { data } = await api.get(`/appointments/${id}`)
  return data.data ?? null
}

export async function updateAppointmentDetails(id: number, payload: {
  doctor_id?: number
  appointment_date?: string
  appointment_time?: string
  condition_notes?: string | null
  note?: string | null
}) {
  const { data } = await api.put(`/appointments/${id}`, payload)
  return data.data ?? data
}

export async function updateAppointmentStatus(id: number, status: string) {
  const { data } = await api.put(`/appointments/${id}/status`, { status })
  return data.data ?? data
}

export async function deleteAppointment(id: number) {
  await api.delete(`/appointments/${id}`)
}

// ── Patient search ────────────────────────────────────────────────────────────

export async function searchPatients(q: string) {
  if (q.trim().length < 2) return []
  const { data } = await api.get('/patients/search', { params: { q } })
  return Array.isArray(data) ? data : (data.data ?? [])
}
```

---

## Key differences from the original spec

| Topic | Original spec | Actual implementation |
|---|---|---|
| Doctor field | `doctor` string in request | `doctor_id` integer FK in request |
| Doctor in response | `doctor` string only | Both `doctor_id` (FK) and `doctor` (display name) |
| List pagination | `per_page` / `page` params | Plain array, max 500 rows; use `?date` to limit |
| Appointment filter | `?doctor=Juan Dela Cruz` | `?doctor_id=3` |
| Status value | `pending` (spec) | `pending` (implemented — renamed from `waiting`) |
| Notifications | `/api/notifications`, `/push` | Handled via Pusher (future — not in this release) |

---

## Running migrations

```bash
php artisan migrate
```

After migrating on an existing database, re-seed RBAC to apply the new
admin permissions:

```bash
php artisan db:seed --class=RbacSeeder
```
