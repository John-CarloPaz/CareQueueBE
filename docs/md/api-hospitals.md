# CareQueue API – Hospital Management (Integration Guide)

## Base configuration

- Base URL example: `http://localhost:8000`
- All routes are prefixed with `/api`.
- Auth: **Sanctum personal access tokens**.

### Headers (all endpoints require auth)

```
Authorization: Bearer <token>
Accept: application/json
Content-Type: application/json
```

## Permissions

| Action | Required permission |
|---|---|
| `GET /api/hospitals`, `GET /api/hospitals/{id}` | `hospitals.view` |
| `POST /api/hospitals` | `hospitals.create` |
| `PUT/PATCH /api/hospitals/{id}` | `hospitals.edit` |
| `DELETE /api/hospitals/{id}` | `hospitals.delete` |

---

## Field reference

| Field | Type | Rules |
|---|---|---|
| `name` | string | required, max 255, unique |
| `street` | string | nullable |
| `barangay` | string | nullable |
| `city` | string | nullable |
| `province` | string | nullable |
| `zip_code` | string | nullable, max 10 |
| `phone` | string | nullable, max 30 |
| `email` | string | nullable, valid email |
| `website` | string | nullable, valid URL |
| `type` | string | required — `Public` \| `Private` \| `Government` |

---

## 1) List hospitals

### GET `/api/hospitals`

Query params:

| Param | Type | Description |
|---|---|---|
| `per_page` | int | Default 15, max 100 |
| `q` | string | Search by name (partial match) |
| `type` | string | Filter by `Public`, `Private`, or `Government` |
| `page` | int | Page number |

```bash
curl -s "http://localhost:8000/api/hospitals?per_page=15&q=St.&type=Public" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN"
```

Response `200`:

```json
{
  "current_page": 1,
  "data": [
    {
      "id": 1,
      "name": "St. Luke's Medical Center",
      "street": "279 E. Rodriguez Sr. Ave.",
      "barangay": "Quezon City",
      "city": "Quezon City",
      "province": "Metro Manila",
      "zip_code": "1112",
      "phone": "02-8789-7700",
      "email": "info@stlukes.com.ph",
      "website": "https://stlukes.com.ph",
      "type": "Private",
      "doctors_count": 12,
      "created_at": "2026-05-04T08:00:00.000000Z",
      "updated_at": "2026-05-04T08:00:00.000000Z"
    }
  ],
  "first_page_url": "http://localhost:8000/api/hospitals?page=1",
  "from": 1,
  "last_page": 1,
  "last_page_url": "http://localhost:8000/api/hospitals?page=1",
  "links": [],
  "next_page_url": null,
  "path": "http://localhost:8000/api/hospitals",
  "per_page": 15,
  "prev_page_url": null,
  "to": 1,
  "total": 1
}
```

> `doctors_count` — number of doctors currently assigned to this hospital.

---

## 2) Create hospital

### POST `/api/hospitals`

```bash
curl -s -X POST "http://localhost:8000/api/hospitals" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "name": "Philippine General Hospital",
    "street": "Taft Avenue",
    "barangay": "Ermita",
    "city": "Manila",
    "province": "Metro Manila",
    "zip_code": "1000",
    "phone": "02-8554-8400",
    "email": "info@pgh.gov.ph",
    "website": "https://pgh.upm.edu.ph",
    "type": "Government"
  }'
```

Response `201`:

```json
{
  "data": {
    "id": 2,
    "name": "Philippine General Hospital",
    "street": "Taft Avenue",
    "barangay": "Ermita",
    "city": "Manila",
    "province": "Metro Manila",
    "zip_code": "1000",
    "phone": "02-8554-8400",
    "email": "info@pgh.gov.ph",
    "website": "https://pgh.upm.edu.ph",
    "type": "Government",
    "created_at": "2026-05-04T08:30:00.000000Z",
    "updated_at": "2026-05-04T08:30:00.000000Z"
  }
}
```

### Validation errors `422`

```json
{
  "message": "The name has already been taken.",
  "errors": {
    "name": ["The name has already been taken."],
    "type": ["The selected type is invalid."]
  }
}
```

---

## 3) Get hospital

### GET `/api/hospitals/{id}`

Returns the hospital with `doctors_count`.

```bash
curl -s "http://localhost:8000/api/hospitals/2" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN"
```

Response `200`:

```json
{
  "data": {
    "id": 2,
    "name": "Philippine General Hospital",
    "street": "Taft Avenue",
    "barangay": "Ermita",
    "city": "Manila",
    "province": "Metro Manila",
    "zip_code": "1000",
    "phone": "02-8554-8400",
    "email": "info@pgh.gov.ph",
    "website": "https://pgh.upm.edu.ph",
    "type": "Government",
    "doctors_count": 0,
    "created_at": "2026-05-04T08:30:00.000000Z",
    "updated_at": "2026-05-04T08:30:00.000000Z"
  }
}
```

---

## 4) Update hospital

### PUT `/api/hospitals/{id}`

Send only the fields you want to change. All fields follow the same rules as create (`name` unique-ignores-self on update).

```bash
curl -s -X PUT "http://localhost:8000/api/hospitals/2" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "name": "Philippine General Hospital",
    "phone": "02-8554-8888",
    "type": "Government"
  }'
```

Response `200`:

```json
{
  "data": {
    "id": 2,
    "name": "Philippine General Hospital",
    "phone": "02-8554-8888",
    "type": "Government",
    "updated_at": "2026-05-04T09:00:00.000000Z"
  }
}
```

---

## 5) Delete hospital

### DELETE `/api/hospitals/{id}`

> **Warning:** Deleting a hospital that still has doctors assigned will fail with a foreign key constraint error. Reassign or remove the doctors first.

```bash
curl -s -X DELETE "http://localhost:8000/api/hospitals/2" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN"
```

Response `204` — empty body.

---

## TypeScript helpers (Axios)

Assumes your Axios instance has `baseURL` set to `VITE_API_BASE_URL + '/api'`.

```ts
// types/hospital.ts
export interface Hospital {
  id: number
  name: string
  street: string | null
  barangay: string | null
  city: string | null
  province: string | null
  zip_code: string | null
  phone: string | null
  email: string | null
  website: string | null
  type: 'Public' | 'Private' | 'Government'
  doctors_count?: number
  created_at: string
  updated_at: string
}

export interface HospitalPayload {
  name: string
  type: 'Public' | 'Private' | 'Government'
  street?: string | null
  barangay?: string | null
  city?: string | null
  province?: string | null
  zip_code?: string | null
  phone?: string | null
  email?: string | null
  website?: string | null
}

export interface HospitalListParams {
  q?: string
  type?: 'Public' | 'Private' | 'Government'
  per_page?: number
  page?: number
}
```

```ts
// api/hospitals.ts
import { api } from '@/api/http'
import type { Hospital, HospitalPayload, HospitalListParams } from '@/types/hospital'

export async function listHospitals(params?: HospitalListParams) {
  const { data } = await api.get('/hospitals', { params })
  return data // Laravel paginator — data.data is the array
}

export async function getHospital(id: number): Promise<Hospital> {
  const { data } = await api.get(`/hospitals/${id}`)
  return data.data
}

export async function createHospital(payload: HospitalPayload): Promise<Hospital> {
  const { data } = await api.post('/hospitals', payload)
  return data.data
}

export async function updateHospital(id: number, payload: Partial<HospitalPayload>): Promise<Hospital> {
  const { data } = await api.put(`/hospitals/${id}`, payload)
  return data.data
}

export async function deleteHospital(id: number): Promise<void> {
  await api.delete(`/hospitals/${id}`)
}
```

---

## Common error responses

| Status | Meaning |
|---|---|
| `401` | Missing or invalid token |
| `403` | Authenticated but lacks the required permission |
| `404` | Hospital not found |
| `422` | Validation failed — check `errors` object |
| `500` | FK constraint — likely doctors still assigned on delete |
