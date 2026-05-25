# CareQueue – Prescriptions API Integration Guide

> **Scope:** Prescription CRUD — create, view, update, and delete prescriptions linked to a doctor and patient.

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

| Permission             | Who needs it                         |
|------------------------|--------------------------------------|
| `prescriptions.view`   | super_admin, admin, doctor           |
| `prescriptions.create` | super_admin, doctor                  |
| `prescriptions.edit`   | super_admin, doctor                  |
| `prescriptions.delete` | super_admin                          |

---

## Prescription object shape

All endpoints that return prescription data use this shape:

```json
{
  "id": 1,
  "code": "RX-000001",
  "patient_id": 10,
  "appointment_id": 42,
  "doctor_id": 3,
  "diagnosis": "Upper Respiratory Tract Infection",
  "medicines": [
    {
      "name": "Amoxicillin",
      "dosage": "500mg",
      "frequency": "3x a day",
      "duration": "7 days",
      "route": "oral",
      "quantity": 21,
      "instructions": "Take after meals"
    },
    {
      "name": "Paracetamol",
      "dosage": "500mg",
      "frequency": "every 4–6 hours as needed",
      "duration": "3 days",
      "route": "oral",
      "quantity": 12,
      "instructions": "Take when fever exceeds 38°C"
    }
  ],
  "vital_signs": {
    "blood_pressure": "120/80",
    "temperature_celsius": 37.8,
    "pulse_rate": 88,
    "respiratory_rate": 20,
    "weight_kg": 65,
    "height_cm": 162,
    "oxygen_saturation": 97
  },
  "allergy_notes": "NKDA (No Known Drug Allergy)",
  "follow_up_date": "2026-05-22",
  "notes": "Patient advised to rest and increase fluid intake.",
  "status": "active",
  "prescribed_date": "2026-05-08",
  "created_at": "2026-05-08T09:15:00+08:00",
  "updated_at": "2026-05-08T09:15:00+08:00",
  "patient": {
    "id": 10,
    "code": "PAT-000010",
    "first_name": "Maria",
    "middle_name": "Cruz",
    "last_name": "Santos",
    "name_extension": null,
    "gender": "Female",
    "date_of_birth": "1990-03-15",
    "age": 36,
    "mobile": "09171234567",
    "email": "maria.santos@example.com"
  },
  "doctor": {
    "id": 3,
    "code": "DOC-000003",
    "first_name": "Juan",
    "middle_name": null,
    "last_name": "Dela Cruz",
    "license_number": "0012345",
    "specialization": {
      "id": 2,
      "name": "Internal Medicine"
    }
  },
  "appointment": {
    "id": 42,
    "code": "APT-000042",
    "appointment_date": "2026-05-08",
    "appointment_time": "09:00:00",
    "status": "completed"
  }
}
```

### `status` values

| Value       | Meaning                                      |
|-------------|----------------------------------------------|
| `active`    | Prescription is current and valid (default)  |
| `dispensed` | Medicines have been dispensed                |
| `expired`   | Past validity / not filled                   |

### `medicines` array — field reference

| Field          | Type    | Required | Description                              |
|----------------|---------|----------|------------------------------------------|
| `name`         | string  | Yes      | Generic or brand name of the medicine    |
| `dosage`       | string  | Yes      | Amount per dose (e.g. `500mg`, `1 tab`)  |
| `frequency`    | string  | Yes      | How often (e.g. `3x a day`, `OD`, `BID`)|
| `duration`     | string  | No       | How long (e.g. `7 days`, `until finished`)|
| `route`        | string  | No       | Administration route (e.g. `oral`, `IV`) |
| `quantity`     | integer | No       | Total quantity to dispense               |
| `instructions` | string  | No       | Special instructions for the patient     |

### `vital_signs` object — field reference

| Field                  | Type    | Description               |
|------------------------|---------|---------------------------|
| `blood_pressure`       | string  | e.g. `"120/80"`           |
| `temperature_celsius`  | float   | e.g. `37.8`               |
| `pulse_rate`           | integer | beats per minute          |
| `respiratory_rate`     | integer | breaths per minute        |
| `weight_kg`            | float   | kilograms                 |
| `height_cm`            | float   | centimeters               |
| `oxygen_saturation`    | float   | percentage (0–100)        |

All vital sign fields are optional. Omit the entire `vital_signs` key if not recorded.

---

## Endpoints

### 1. List prescriptions

```
GET /api/prescriptions
```

#### Query parameters

| Parameter      | Type    | Description                                    |
|----------------|---------|------------------------------------------------|
| `patient_id`   | integer | Filter by patient                              |
| `doctor_id`    | integer | Filter by doctor                               |
| `appointment_id` | integer | Filter by appointment                        |
| `status`       | string  | `active` \| `dispensed` \| `expired`          |
| `date_from`    | date    | Filter `prescribed_date` ≥ this date (YYYY-MM-DD) |
| `date_to`      | date    | Filter `prescribed_date` ≤ this date (YYYY-MM-DD) |
| `search`       | string  | Searches `code` and `diagnosis`               |
| `per_page`     | integer | Results per page (default: 15, max: 100)       |
| `page`         | integer | Page number                                    |

#### Sample request

```
GET /api/prescriptions?patient_id=10&status=active&per_page=10
Authorization: Bearer <token>
```

#### Sample response `200 OK`

```json
{
  "current_page": 1,
  "data": [
    {
      "id": 1,
      "code": "RX-000001",
      "patient_id": 10,
      "appointment_id": 42,
      "doctor_id": 3,
      "diagnosis": "Upper Respiratory Tract Infection",
      "medicines": [
        {
          "name": "Amoxicillin",
          "dosage": "500mg",
          "frequency": "3x a day",
          "duration": "7 days",
          "route": "oral",
          "quantity": 21,
          "instructions": "Take after meals"
        }
      ],
      "vital_signs": {
        "blood_pressure": "120/80",
        "temperature_celsius": 37.8,
        "pulse_rate": 88,
        "weight_kg": 65,
        "height_cm": 162,
        "oxygen_saturation": 97
      },
      "allergy_notes": "NKDA",
      "follow_up_date": "2026-05-22",
      "notes": null,
      "status": "active",
      "prescribed_date": "2026-05-08",
      "created_at": "2026-05-08T09:15:00+08:00",
      "updated_at": "2026-05-08T09:15:00+08:00",
      "patient": { "id": 10, "code": "PAT-000010", "first_name": "Maria", "last_name": "Santos" },
      "doctor": { "id": 3, "code": "DOC-000003", "first_name": "Juan", "last_name": "Dela Cruz" },
      "appointment": { "id": 42, "code": "APT-000042", "appointment_date": "2026-05-08", "status": "completed" }
    }
  ],
  "first_page_url": "http://localhost:8000/api/prescriptions?page=1",
  "from": 1,
  "last_page": 1,
  "last_page_url": "http://localhost:8000/api/prescriptions?page=1",
  "next_page_url": null,
  "path": "http://localhost:8000/api/prescriptions",
  "per_page": 10,
  "prev_page_url": null,
  "to": 1,
  "total": 1
}
```

---

### 2. Get a single prescription

```
GET /api/prescriptions/{id}
```

#### Sample request

```
GET /api/prescriptions/1
Authorization: Bearer <token>
```

#### Sample response `200 OK`

```json
{
  "data": {
    "id": 1,
    "code": "RX-000001",
    "patient_id": 10,
    "appointment_id": 42,
    "doctor_id": 3,
    "diagnosis": "Upper Respiratory Tract Infection",
    "medicines": [
      {
        "name": "Amoxicillin",
        "dosage": "500mg",
        "frequency": "3x a day",
        "duration": "7 days",
        "route": "oral",
        "quantity": 21,
        "instructions": "Take after meals"
      },
      {
        "name": "Paracetamol",
        "dosage": "500mg",
        "frequency": "every 4–6 hours as needed",
        "duration": "3 days",
        "route": "oral",
        "quantity": 12,
        "instructions": "Take when fever exceeds 38°C"
      }
    ],
    "vital_signs": {
      "blood_pressure": "120/80",
      "temperature_celsius": 37.8,
      "pulse_rate": 88,
      "respiratory_rate": 20,
      "weight_kg": 65,
      "height_cm": 162,
      "oxygen_saturation": 97
    },
    "allergy_notes": "NKDA (No Known Drug Allergy)",
    "follow_up_date": "2026-05-22",
    "notes": "Patient advised to rest and increase fluid intake.",
    "status": "active",
    "prescribed_date": "2026-05-08",
    "created_at": "2026-05-08T09:15:00+08:00",
    "updated_at": "2026-05-08T09:15:00+08:00",
    "patient": {
      "id": 10,
      "code": "PAT-000010",
      "first_name": "Maria",
      "middle_name": "Cruz",
      "last_name": "Santos",
      "gender": "Female",
      "date_of_birth": "1990-03-15",
      "age": 36,
      "mobile": "09171234567",
      "email": "maria.santos@example.com"
    },
    "doctor": {
      "id": 3,
      "code": "DOC-000003",
      "first_name": "Juan",
      "middle_name": null,
      "last_name": "Dela Cruz",
      "license_number": "0012345",
      "specialization": {
        "id": 2,
        "name": "Internal Medicine"
      }
    },
    "appointment": {
      "id": 42,
      "code": "APT-000042",
      "appointment_date": "2026-05-08",
      "appointment_time": "09:00:00",
      "status": "completed"
    }
  }
}
```

---

### 3. Create a prescription

```
POST /api/prescriptions
```

#### Request body

```json
{
  "patient_id": 10,
  "appointment_id": 42,
  "doctor_id": 3,
  "prescribed_date": "2026-05-08",
  "diagnosis": "Upper Respiratory Tract Infection",
  "allergy_notes": "NKDA (No Known Drug Allergy)",
  "follow_up_date": "2026-05-22",
  "notes": "Patient advised to rest and increase fluid intake.",
  "status": "active",
  "medicines": [
    {
      "name": "Amoxicillin",
      "dosage": "500mg",
      "frequency": "3x a day",
      "duration": "7 days",
      "route": "oral",
      "quantity": 21,
      "instructions": "Take after meals"
    },
    {
      "name": "Paracetamol",
      "dosage": "500mg",
      "frequency": "every 4–6 hours as needed",
      "duration": "3 days",
      "route": "oral",
      "quantity": 12,
      "instructions": "Take when fever exceeds 38°C"
    }
  ],
  "vital_signs": {
    "blood_pressure": "120/80",
    "temperature_celsius": 37.8,
    "pulse_rate": 88,
    "respiratory_rate": 20,
    "weight_kg": 65,
    "height_cm": 162,
    "oxygen_saturation": 97
  }
}
```

#### Minimal valid request body (only required fields)

```json
{
  "patient_id": 10,
  "doctor_id": 3,
  "prescribed_date": "2026-05-08",
  "medicines": [
    {
      "name": "Paracetamol",
      "dosage": "500mg",
      "frequency": "every 4–6 hours as needed"
    }
  ]
}
```

#### Sample response `201 Created`

```json
{
  "data": {
    "id": 1,
    "code": "RX-000001",
    "patient_id": 10,
    "appointment_id": 42,
    "doctor_id": 3,
    "diagnosis": "Upper Respiratory Tract Infection",
    "medicines": [ ... ],
    "vital_signs": { ... },
    "allergy_notes": "NKDA (No Known Drug Allergy)",
    "follow_up_date": "2026-05-22",
    "notes": "Patient advised to rest and increase fluid intake.",
    "status": "active",
    "prescribed_date": "2026-05-08",
    "created_at": "2026-05-08T09:15:00+08:00",
    "updated_at": "2026-05-08T09:15:00+08:00",
    "patient": { ... },
    "doctor": { ... },
    "appointment": { ... }
  }
}
```

#### Validation error `422 Unprocessable Entity`

```json
{
  "message": "The medicines field is required.",
  "errors": {
    "medicines": ["The medicines field is required."],
    "medicines.0.name": ["The medicines.0.name field is required."],
    "doctor_id": ["The selected doctor id is invalid."]
  }
}
```

---

### 4. Update a prescription

```
PUT /api/prescriptions/{id}
```

> Accepts the same body as **Create**. All fields are re-validated on every update.
> `code` is read-only and cannot be changed.

#### Sample request — mark as dispensed and update medicines

```json
{
  "patient_id": 10,
  "doctor_id": 3,
  "prescribed_date": "2026-05-08",
  "status": "dispensed",
  "medicines": [
    {
      "name": "Amoxicillin",
      "dosage": "500mg",
      "frequency": "3x a day",
      "duration": "7 days",
      "route": "oral",
      "quantity": 21,
      "instructions": "Take after meals"
    }
  ]
}
```

#### Sample response `200 OK`

```json
{
  "data": {
    "id": 1,
    "code": "RX-000001",
    "status": "dispensed",
    ...
  }
}
```

---

### 5. Delete a prescription

```
DELETE /api/prescriptions/{id}
```

#### Sample response `204 No Content`

_(empty body)_

---

## Error responses

| Status | Cause                                         |
|--------|-----------------------------------------------|
| `401`  | Missing or invalid Bearer token               |
| `403`  | Authenticated but lacks the required permission |
| `404`  | Prescription not found                        |
| `422`  | Validation failed — see `errors` object       |

---

## Validation rules — full reference

| Field                            | Rules                                                  |
|----------------------------------|--------------------------------------------------------|
| `patient_id`                     | Required. Must exist in `patients`                    |
| `appointment_id`                 | Optional. Must exist in `appointments`                |
| `doctor_id`                      | Required. Must exist in `doctors`                     |
| `prescribed_date`                | Required. Valid date string                           |
| `diagnosis`                      | Optional. Max 500 characters                          |
| `allergy_notes`                  | Optional. Free text                                   |
| `follow_up_date`                 | Optional. Date ≥ `prescribed_date`                    |
| `notes`                          | Optional. Free text                                   |
| `status`                         | Optional. `active` \| `dispensed` \| `expired`        |
| `medicines`                      | Required. Array, minimum 1 item                       |
| `medicines[].name`               | Required. Max 255 characters                          |
| `medicines[].dosage`             | Required. Max 100 characters                          |
| `medicines[].frequency`          | Required. Max 100 characters                          |
| `medicines[].duration`           | Optional. Max 100 characters                          |
| `medicines[].route`              | Optional. Max 100 characters                          |
| `medicines[].quantity`           | Optional. Integer ≥ 1                                 |
| `medicines[].instructions`       | Optional. Free text                                   |
| `vital_signs`                    | Optional. Object                                      |
| `vital_signs.blood_pressure`     | Optional. String, max 20 chars (e.g. `"120/80"`)     |
| `vital_signs.temperature_celsius`| Optional. Numeric 30–45                              |
| `vital_signs.pulse_rate`         | Optional. Integer ≥ 0                                 |
| `vital_signs.respiratory_rate`   | Optional. Integer ≥ 0                                 |
| `vital_signs.weight_kg`          | Optional. Numeric ≥ 0                                 |
| `vital_signs.height_cm`          | Optional. Numeric ≥ 0                                 |
| `vital_signs.oxygen_saturation`  | Optional. Numeric 0–100                               |

---

## Common frontend patterns

### Fetch all prescriptions for a patient

```js
const { data } = await api.get('/prescriptions', {
  params: { patient_id: patientId, per_page: 50 }
})
const prescriptions = data.data
```

### Fetch all prescriptions written by a doctor

```js
const { data } = await api.get('/prescriptions', {
  params: { doctor_id: doctorId, status: 'active' }
})
```

### Fetch prescriptions tied to a completed appointment

```js
const { data } = await api.get('/prescriptions', {
  params: { appointment_id: appointmentId }
})
```

### Create a prescription

```js
const payload = {
  patient_id: 10,
  doctor_id: 3,
  appointment_id: 42,
  prescribed_date: '2026-05-08',
  diagnosis: 'URTI',
  allergy_notes: 'NKDA',
  follow_up_date: '2026-05-22',
  medicines: [
    { name: 'Amoxicillin', dosage: '500mg', frequency: '3x a day', duration: '7 days', quantity: 21 }
  ],
  vital_signs: {
    blood_pressure: '120/80',
    temperature_celsius: 37.8,
    pulse_rate: 88
  }
}

const { data } = await api.post('/prescriptions', payload)
const prescription = data.data
```

### Update prescription status to dispensed

```js
// PUT requires the full payload — send all existing fields
const { data } = await api.put(`/prescriptions/${id}`, {
  ...existingPrescription,
  status: 'dispensed'
})
```

### Delete a prescription

```js
await api.delete(`/prescriptions/${id}`)
```

---

## Notes for the UI

- **`code`** (`RX-000001`) is auto-generated on creation. Display it as the prescription ID. It is read-only.
- **`medicines`** is always an array — render it as a table or list. It is never a plain string.
- **`vital_signs`** may be `null` if not recorded at the time of the visit. Guard against `null` before rendering individual fields.
- **`appointment_id`** is optional — a prescription can exist without a linked appointment (e.g. walk-in or manual entry).
- **`follow_up_date`** drives any follow-up reminder UI. It must be on or after `prescribed_date`.
- The list endpoint returns a **paginated** response (`data`, `total`, `current_page`, etc.) — not a plain array.
