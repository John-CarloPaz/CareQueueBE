# CareQueue API – Doctors (Integration Guide)

This guide documents the existing **Doctors** API endpoints in the backend.

## Base configuration

- Base URL example: `http://localhost:8000`
- All routes are prefixed with `/api`.
- Auth: **Sanctum personal access tokens**.

### Headers (protected endpoints)

- `Authorization: Bearer <token>`
- `Accept: application/json`

## Permissions

All Doctors endpoints are protected and permission-gated:

- `GET /api/doctors`, `GET /api/doctors/{doctor}` → `doctors.view`
- `POST /api/doctors` → `doctors.create`
- `PUT/PATCH /api/doctors/{doctor}` → `doctors.edit`
- `DELETE /api/doctors/{doctor}` → `doctors.delete`

---

## 1) List doctors

### GET `/api/doctors`

Query params:

- `per_page` (default 15, max 100)
- `q` (optional search: first_name/last_name/code)
- `hospital_id` (optional int)
- `office_id` (optional int)
- `specialization_id` (optional int)
- `status` (optional: `IN` | `OUT`)

---

## 1b) List available doctors (manual booking)

### GET `/api/doctors/available`

Returns only doctors who are available to book **on a given date** (default: today).

Availability rule (manual booking):
- Doctor must have at least one **active** schedule on the day-of-week of the requested date
- Remaining capacity must be available: `capacity (sum of max_patients for that day) > queue_length (appointments on that date with status pending/approved/arrived/waiting)`

Query params:

- `date` (optional `YYYY-MM-DD`, default today)
- `per_page` (default 15, max 100)
- `q` (optional search: first_name/last_name/code)
- `hospital_id` (optional int)
- `office_id` (optional int)
- `specialization_id` (optional int)

Response:

- Same shape as `GET /api/doctors` (paginated doctors with `hospital`, `office`, `specialization`)
- Adds computed fields per row: `capacity` and `queue_length`

Example:

```bash
curl -s "http://localhost:8000/api/doctors/available?date=2026-05-19&per_page=15&q=ana&hospital_id=1&specialization_id=3" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN"
```

Success response `200` (Laravel paginator shape):

```json
{
  "current_page": 1,
  "data": [
    {
      "id": 10,
      "user_id": null,
      "code": "DR-00010",
      "first_name": "Ana",
      "last_name": "Santos",
      "middle_name": null,
      "name_extension": null,
      "gender": "Female",
      "date_of_birth": "1985-06-10",
      "religion": null,
      "civil_status": "Married",
      "landline": null,
      "mobile": "09171234567",
      "email": "ana.santos@example.com",
      "address": "Manila",
      "specialization_id": 3,
      "sub_specialization": null,
      "hospital_id": 1,
      "office_id": 2,
      "license_number": "LIC-12345",
      "years_experience": 10,
      "medical_school": "UP College of Medicine",
      "status": "IN",
      "photo_url": null,
      "created_at": "2026-05-03T10:00:00.000000Z",
      "updated_at": "2026-05-03T10:00:00.000000Z",
      "hospital": { "id": 1, "name": "General Hospital" },
      "office": { "id": 2, "name": "Clinic A" },
      "specialization": { "id": 3, "name": "Cardiology" }
    }
  ],
  "first_page_url": "http://localhost:8000/api/doctors?page=1",
  "from": 1,
  "last_page": 1,
  "last_page_url": "http://localhost:8000/api/doctors?page=1",
  "links": [],
  "next_page_url": null,
  "path": "http://localhost:8000/api/doctors",
  "per_page": 15,
  "prev_page_url": null,
  "to": 1,
  "total": 1
}
```

---

## 2) Create doctor

### POST `/api/doctors`

Required fields:

- `code`
- `first_name`, `last_name`
- `gender` (`Male` | `Female` | `Other`)
- `hospital_id`, `office_id`

Optional fields include: `user_id`, `middle_name`, `name_extension`, `date_of_birth`, `religion`, `civil_status`, `landline`, `mobile`, `email`, `address`, `specialization_id`, `sub_specialization`, `license_number`, `years_experience`, `medical_school`, `status` (`IN`|`OUT`), `photo_url`.

Request body example:

```json
{
  "code": "DR-00011",
  "first_name": "Ben",
  "last_name": "Cruz",
  "gender": "Male",
  "hospital_id": 1,
  "office_id": 2,
  "specialization_id": 3,
  "status": "IN",
  "email": "ben.cruz@example.com",
  "mobile": "09170000000"
}
```

Success response `201`:

```json
{
  "data": {
    "id": 11,
    "code": "DR-00011",
    "first_name": "Ben",
    "last_name": "Cruz",
    "gender": "Male",
    "hospital_id": 1,
    "office_id": 2,
    "specialization_id": 3,
    "status": "IN",
    "created_at": "2026-05-03T10:00:00.000000Z",
    "updated_at": "2026-05-03T10:00:00.000000Z",
    "hospital": { "id": 1, "name": "General Hospital" },
    "office": { "id": 2, "name": "Clinic A" },
    "specialization": { "id": 3, "name": "Cardiology" }
  }
}
```

---

## 3) Get doctor details

### GET `/api/doctors/{doctor}`

This endpoint returns the doctor with:

- `hospital`, `office`, `specialization`
- `schedules` (from `doctor_schedules`)

Example:

```bash
curl -s "http://localhost:8000/api/doctors/11" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN"
```

Success response `200`:

```json
{
  "data": {
    "id": 11,
    "code": "DR-00011",
    "first_name": "Ben",
    "last_name": "Cruz",
    "status": "IN",
    "hospital": { "id": 1, "name": "General Hospital" },
    "office": { "id": 2, "name": "Clinic A" },
    "specialization": { "id": 3, "name": "Cardiology" },
    "schedules": [
      {
        "id": 1,
        "doctor_id": 11,
        "day_of_week": 1,
        "time_slot": "09:00:00",
        "created_at": "2026-05-03T10:00:00.000000Z"
      }
    ]
  }
}
```

---

## 4) Update doctor

### PUT/PATCH `/api/doctors/{doctor}`

Uses the same validation rules as create.

Request body example:

```json
{
  "first_name": "Benjamin",
  "status": "OUT",
  "years_experience": 12
}
```

Success response `200`:

```json
{
  "data": {
    "id": 11,
    "code": "DR-00011",
    "first_name": "Benjamin",
    "last_name": "Cruz",
    "status": "OUT",
    "years_experience": 12,
    "hospital": { "id": 1, "name": "General Hospital" },
    "office": { "id": 2, "name": "Clinic A" },
    "specialization": { "id": 3, "name": "Cardiology" },
    "schedules": []
  }
}
```

---

## 5) Delete doctor

### DELETE `/api/doctors/{doctor}`

Success response `204` (empty body).

---

## Copy/paste Axios helpers (minimal)

If your Axios client uses `baseURL = VITE_API_BASE_URL + '/api'`:

```ts
import { api } from '@/api/http'

export type DoctorDto = any

export async function listDoctors(params?: {
  q?: string
  per_page?: number
  page?: number
  hospital_id?: number
  office_id?: number
  specialization_id?: number
  status?: 'IN' | 'OUT'
}) {
  const { data } = await api.get('/doctors', { params })
  return data
}

export async function getDoctor(id: number) {
  const { data } = await api.get(`/doctors/${id}`)
  return data.data
}

export async function createDoctor(payload: Record<string, any>) {
  const { data } = await api.post('/doctors', payload)
  return data.data
}

export async function updateDoctor(id: number, payload: Record<string, any>) {
  const { data } = await api.put(`/doctors/${id}`, payload)
  return data.data
}

export async function deleteDoctor(id: number) {
  await api.delete(`/doctors/${id}`)
}
```
