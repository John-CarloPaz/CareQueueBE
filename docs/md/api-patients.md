# CareQueue – Patients API Integration Guide

> **Scope:** Patient management (admin-facing) — list, search, create, view, update, and delete patient records.
> Auth and patient self-registration are covered in a separate guide.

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

| Permission          | Who needs it                    |
|---------------------|---------------------------------|
| `patients.view`     | super_admin, admin, doctor      |
| `patients.create`   | super_admin, admin              |
| `patients.edit`     | super_admin, admin              |
| `patients.delete`   | super_admin                     |

---

## Patient object shape

All endpoints that return patient data use this shape:

```json
{
  "id": 1,
  "code": "PAT-000001",
  "user_id": 5,
  "first_name": "Maria",
  "middle_name": "Cruz",
  "last_name": "Santos",
  "name_extension": null,
  "gender": "Female",
  "date_of_birth": "1990-03-15",
  "age": 36,
  "religion": "Roman Catholic",
  "landline": null,
  "mobile": "09171234567",
  "email": "maria.santos@example.com",
  "created_at": "2026-05-08T09:15:00+08:00",
  "updated_at": "2026-05-08T09:15:00+08:00",
  "user": {
    "id": 5,
    "role": "patient",
    "username": "mariasantos",
    "email": "maria.santos@example.com",
    "mobile": "09171234567",
    "is_active": true,
    "created_at": "2026-05-08T09:00:00+08:00",
    "updated_at": "2026-05-08T09:00:00+08:00"
  }
}
```

> `appointments` is only included on the **single record** endpoint (`GET /api/patients/{id}`).

### `gender` values

| Value    | Meaning  |
|----------|----------|
| `Male`   | Male     |
| `Female` | Female   |
| `Other`  | Other    |

---

## Endpoints

### 1. List patients

```
GET /api/patients
```

#### Query parameters

| Parameter  | Type    | Description                                                         |
|------------|---------|---------------------------------------------------------------------|
| `q`        | string  | Searches `first_name`, `last_name`, `code`, `mobile`, and `email`  |
| `per_page` | integer | Results per page (default: 15, max: 100)                            |
| `page`     | integer | Page number                                                         |

#### Sample request

```
GET /api/patients?q=santos&per_page=10
Authorization: Bearer <token>
```

#### Sample response `200 OK`

```json
{
  "current_page": 1,
  "data": [
    {
      "id": 1,
      "code": "PAT-000001",
      "user_id": 5,
      "first_name": "Maria",
      "middle_name": "Cruz",
      "last_name": "Santos",
      "name_extension": null,
      "gender": "Female",
      "date_of_birth": "1990-03-15",
      "age": 36,
      "religion": "Roman Catholic",
      "landline": null,
      "mobile": "09171234567",
      "email": "maria.santos@example.com",
      "created_at": "2026-05-08T09:15:00+08:00",
      "updated_at": "2026-05-08T09:15:00+08:00",
      "user": {
        "id": 5,
        "role": "patient",
        "username": "mariasantos",
        "email": "maria.santos@example.com",
        "mobile": "09171234567",
        "is_active": true,
        "created_at": "2026-05-08T09:00:00+08:00",
        "updated_at": "2026-05-08T09:00:00+08:00"
      }
    }
  ],
  "first_page_url": "http://localhost:8000/api/patients?page=1",
  "from": 1,
  "last_page": 1,
  "last_page_url": "http://localhost:8000/api/patients?page=1",
  "next_page_url": null,
  "path": "http://localhost:8000/api/patients",
  "per_page": 10,
  "prev_page_url": null,
  "to": 1,
  "total": 1
}
```

---

### 2. Search patients (typeahead)

```
GET /api/patients/search
```

Lightweight endpoint for "look up existing patient" panels (e.g. when booking an appointment). Returns a plain array of up to 20 matches. Requires at least **2 characters**.

#### Query parameters

| Parameter | Type   | Description                                          |
|-----------|--------|------------------------------------------------------|
| `q`       | string | Searches `first_name`, `last_name`, and `mobile`. Min 2 chars. |

#### Sample request

```
GET /api/patients/search?q=mar
Authorization: Bearer <token>
```

#### Sample response `200 OK`

```json
[
  {
    "id": 1,
    "first_name": "Maria",
    "last_name": "Santos",
    "middle_name": "Cruz",
    "name_extension": null,
    "gender": "Female",
    "date_of_birth": "1990-03-15",
    "age": 36,
    "religion": "Roman Catholic",
    "landline": null,
    "mobile": "09171234567",
    "email": "maria.santos@example.com"
  }
]
```

> Returns an **empty array** `[]` if `q` is fewer than 2 characters — no error thrown.

---

### 3. Get a single patient

```
GET /api/patients/{id}
```

Includes the `appointments` relation (not returned in the list endpoint).

#### Sample request

```
GET /api/patients/1
Authorization: Bearer <token>
```

#### Sample response `200 OK`

```json
{
  "data": {
    "id": 1,
    "code": "PAT-000001",
    "user_id": 5,
    "first_name": "Maria",
    "middle_name": "Cruz",
    "last_name": "Santos",
    "name_extension": null,
    "gender": "Female",
    "date_of_birth": "1990-03-15",
    "age": 36,
    "religion": "Roman Catholic",
    "landline": null,
    "mobile": "09171234567",
    "email": "maria.santos@example.com",
    "created_at": "2026-05-08T09:15:00+08:00",
    "updated_at": "2026-05-08T09:15:00+08:00",
    "user": {
      "id": 5,
      "role": "patient",
      "username": "mariasantos",
      "email": "maria.santos@example.com",
      "mobile": "09171234567",
      "is_active": true,
      "created_at": "2026-05-08T09:00:00+08:00",
      "updated_at": "2026-05-08T09:00:00+08:00"
    },
    "appointments": [
      {
        "id": 42,
        "code": "APT-000042",
        "appointment_date": "2026-05-08",
        "appointment_time": "09:00:00",
        "status": "completed"
      }
    ]
  }
}
```

---

### 4. Create a patient

```
POST /api/patients
```

> **Workflow note:** Creating a patient requires a pre-existing `User` account with `role = patient`.
> The typical admin flow is: create the User via `POST /api/users` (role: `patient`) → then create the Patient record here with the returned `user_id`.
> The `code` field (`PAT-XXXXX`) is **auto-generated** — do not send it.

#### Request body

```json
{
  "user_id": 5,
  "first_name": "Maria",
  "middle_name": "Cruz",
  "last_name": "Santos",
  "name_extension": null,
  "gender": "Female",
  "date_of_birth": "1990-03-15",
  "age": 36,
  "religion": "Roman Catholic",
  "landline": null,
  "mobile": "09171234567",
  "email": "maria.santos@example.com"
}
```

#### Minimal valid request body (only required fields)

```json
{
  "user_id": 5,
  "first_name": "Maria",
  "last_name": "Santos"
}
```

#### Sample response `201 Created`

```json
{
  "data": {
    "id": 1,
    "code": "PAT-000001",
    "user_id": 5,
    "first_name": "Maria",
    "middle_name": "Cruz",
    "last_name": "Santos",
    "name_extension": null,
    "gender": "Female",
    "date_of_birth": "1990-03-15",
    "age": 36,
    "religion": "Roman Catholic",
    "landline": null,
    "mobile": "09171234567",
    "email": "maria.santos@example.com",
    "created_at": "2026-05-08T09:15:00+08:00",
    "updated_at": "2026-05-08T09:15:00+08:00",
    "user": {
      "id": 5,
      "role": "patient",
      "username": "mariasantos",
      "email": "maria.santos@example.com",
      "mobile": "09171234567",
      "is_active": true,
      "created_at": "2026-05-08T09:00:00+08:00",
      "updated_at": "2026-05-08T09:00:00+08:00"
    }
  }
}
```

#### Validation error `422 Unprocessable Entity`

```json
{
  "message": "The user id field is required.",
  "errors": {
    "user_id": ["The user id field is required."],
    "first_name": ["The first name field is required."],
    "last_name": ["The last name field is required."]
  }
}
```

---

### 5. Update a patient

```
PUT /api/patients/{id}
```

> Accepts the same body as **Create**. All fields are re-validated on every update.
> `code` is read-only and cannot be changed.
> `user_id` must remain the same patient's user — it cannot be re-assigned to a different user.

#### Sample request body

```json
{
  "user_id": 5,
  "first_name": "Maria",
  "last_name": "Santos",
  "mobile": "09179876543",
  "date_of_birth": "1990-03-15",
  "gender": "Female"
}
```

#### Sample response `200 OK`

```json
{
  "data": {
    "id": 1,
    "code": "PAT-000001",
    "user_id": 5,
    "first_name": "Maria",
    "last_name": "Santos",
    "mobile": "09179876543",
    ...
  }
}
```

---

### 6. Delete a patient

```
DELETE /api/patients/{id}
```

#### Sample response `204 No Content`

_(empty body)_

---

## Error responses

| Status | Cause                                              |
|--------|----------------------------------------------------|
| `401`  | Missing or invalid Bearer token                    |
| `403`  | Authenticated but lacks the required permission    |
| `404`  | Patient not found                                  |
| `422`  | Validation failed — see `errors` object            |

---

## Validation rules — full reference

| Field            | Rules                                                              |
|------------------|--------------------------------------------------------------------|
| `user_id`        | Required. Integer. Must exist in `users`. One patient per user.   |
| `first_name`     | Required. Max 255 characters                                       |
| `last_name`      | Required. Max 255 characters                                       |
| `middle_name`    | Optional. Max 255 characters                                       |
| `name_extension` | Optional. Max 255 characters (e.g. `Jr.`, `III`)                  |
| `gender`         | Optional. `Male` \| `Female` \| `Other`                           |
| `date_of_birth`  | Optional. Valid date string (YYYY-MM-DD)                           |
| `age`            | Optional. Integer 0–150                                            |
| `religion`       | Optional. Max 255 characters                                       |
| `landline`       | Optional. Max 50 characters                                        |
| `mobile`         | Optional. Max 50 characters                                        |
| `email`          | Optional. Valid email. Max 255 characters                          |

---

## Common frontend patterns

### List all patients (paginated)

```js
const { data } = await api.get('/patients', {
  params: { per_page: 15, page: 1 }
})
const patients = data.data
const total = data.total
```

### Search patients by name or mobile

```js
const { data } = await api.get('/patients', {
  params: { q: searchTerm, per_page: 15 }
})
const patients = data.data
```

### Typeahead search (appointment booking panel)

```js
// q must be at least 2 characters
if (searchTerm.length >= 2) {
  const { data } = await api.get('/patients/search', {
    params: { q: searchTerm }
  })
  const suggestions = data // plain array, max 20
}
```

### Get a single patient with appointments

```js
const { data } = await api.get(`/patients/${patientId}`)
const patient = data.data
const appointments = patient.appointments
```

### Create a patient (admin flow — user account must exist first)

```js
// Step 1: create the user account
const { data: userResp } = await api.post('/users', {
  role: 'patient',
  username: 'mariasantos',
  email: 'maria.santos@example.com',
  mobile: '09171234567',
  password: 'TempPassword123!',
  password_confirmation: 'TempPassword123!'
})
const userId = userResp.data.id

// Step 2: create the patient record
const { data: patientResp } = await api.post('/patients', {
  user_id: userId,
  first_name: 'Maria',
  last_name: 'Santos',
  middle_name: 'Cruz',
  gender: 'Female',
  date_of_birth: '1990-03-15',
  mobile: '09171234567',
  email: 'maria.santos@example.com'
})
const patient = patientResp.data
```

### Update a patient

```js
const { data } = await api.put(`/patients/${patientId}`, {
  user_id: patient.user_id, // required on update — send the existing value
  first_name: patient.first_name,
  last_name: patient.last_name,
  mobile: '09179876543'
})
const updated = data.data
```

### Delete a patient

```js
await api.delete(`/patients/${patientId}`)
```

---

## Notes for the UI

- **`code`** (`PAT-000001`) is auto-generated on creation. Display it as the patient ID. It is read-only and cannot be sent in create/update requests.
- **`user_id`** is always required for create and update. On update, always echo back the patient's existing `user_id` — it cannot be changed to another user.
- The **list endpoint** returns `user` but not `appointments`. The **single record endpoint** returns both. Fetch the single record when you need the appointment history.
- The **search endpoint** returns a plain array (not paginated). It is designed for typeahead/autocomplete — do not use it for the main patient list table.
- **`age`** can be sent as an explicit integer for cases where `date_of_birth` is unknown. If both are sent, they are stored independently — the API does not auto-compute `age` from `date_of_birth`.
- **`appointments`** on the single record response is a flat array of basic appointment data. Fetch `/api/appointments?patient_id={id}` for full appointment details with pagination.
- Deleting a patient **cascades** through the linked user account (via `cascadeOnDelete` on the foreign key). Confirm with the user before calling delete.
