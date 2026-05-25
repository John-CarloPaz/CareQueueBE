# CareQueue API – Specialization Management (Integration Guide)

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
| `GET /api/specializations`, `GET /api/specializations/{id}` | `specializations.view` |
| `POST /api/specializations` | `specializations.create` |
| `PUT/PATCH /api/specializations/{id}` | `specializations.edit` |
| `DELETE /api/specializations/{id}` | `specializations.delete` |

> Currently only the `super_admin` role has specialization permissions. Grant them explicitly to other roles via the RBAC API or seeder as needed.

---

## Field reference

| Field | Type | Rules |
|---|---|---|
| `name` | string | required, max 255, unique |
| `description` | string | nullable |

---

## 1) List specializations

### GET `/api/specializations`

Query params:

| Param | Type | Description |
|---|---|---|
| `per_page` | int | Default 15, max 100 |
| `q` | string | Search by name (partial match) |
| `page` | int | Page number |

```bash
curl -s "http://localhost:8000/api/specializations?per_page=15&q=cardio" \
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
      "name": "Cardiology",
      "description": "Diagnosis and treatment of heart conditions.",
      "created_at": "2026-05-04T08:00:00.000000Z",
      "updated_at": "2026-05-04T08:00:00.000000Z"
    }
  ],
  "first_page_url": "http://localhost:8000/api/specializations?page=1",
  "from": 1,
  "last_page": 1,
  "last_page_url": "http://localhost:8000/api/specializations?page=1",
  "links": [],
  "next_page_url": null,
  "path": "http://localhost:8000/api/specializations",
  "per_page": 15,
  "prev_page_url": null,
  "to": 1,
  "total": 1
}
```

---

## 2) Create specialization

### POST `/api/specializations`

```bash
curl -s -X POST "http://localhost:8000/api/specializations" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "name": "Neurology",
    "description": "Disorders of the nervous system."
  }'
```

Response `201`:

```json
{
  "data": {
    "id": 2,
    "name": "Neurology",
    "description": "Disorders of the nervous system.",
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
    "name": ["The name has already been taken."]
  }
}
```

---

## 3) Get specialization

### GET `/api/specializations/{id}`

```bash
curl -s "http://localhost:8000/api/specializations/2" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN"
```

Response `200`:

```json
{
  "data": {
    "id": 2,
    "name": "Neurology",
    "description": "Disorders of the nervous system.",
    "created_at": "2026-05-04T08:30:00.000000Z",
    "updated_at": "2026-05-04T08:30:00.000000Z"
  }
}
```

---

## 4) Update specialization

### PUT `/api/specializations/{id}`

Send only the fields you want to change. `name` uniqueness check ignores the current record on update.

```bash
curl -s -X PUT "http://localhost:8000/api/specializations/2" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "name": "Neurology",
    "description": "Updated description for nervous system disorders."
  }'
```

Response `200`:

```json
{
  "data": {
    "id": 2,
    "name": "Neurology",
    "description": "Updated description for nervous system disorders.",
    "created_at": "2026-05-04T08:30:00.000000Z",
    "updated_at": "2026-05-04T09:00:00.000000Z"
  }
}
```

---

## 5) Delete specialization

### DELETE `/api/specializations/{id}`

> **Warning:** Deleting a specialization that still has doctors assigned will fail with a foreign key constraint error. Reassign or remove the doctors first.

```bash
curl -s -X DELETE "http://localhost:8000/api/specializations/2" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN"
```

Response `204` — empty body.

---

## TypeScript helpers (Axios)

Assumes your Axios instance has `baseURL` set to `VITE_API_BASE_URL + '/api'`.

```ts
// types/specialization.ts
export interface Specialization {
  id: number
  name: string
  description: string | null
  created_at: string
  updated_at: string
}

export interface SpecializationPayload {
  name: string
  description?: string | null
}

export interface SpecializationListParams {
  q?: string
  per_page?: number
  page?: number
}
```

```ts
// api/specializations.ts
import { api } from '@/api/http'
import type { Specialization, SpecializationPayload, SpecializationListParams } from '@/types/specialization'

export async function listSpecializations(params?: SpecializationListParams) {
  const { data } = await api.get('/specializations', { params })
  return data // Laravel paginator — data.data is the array
}

export async function getSpecialization(id: number): Promise<Specialization> {
  const { data } = await api.get(`/specializations/${id}`)
  return data.data
}

export async function createSpecialization(payload: SpecializationPayload): Promise<Specialization> {
  const { data } = await api.post('/specializations', payload)
  return data.data
}

export async function updateSpecialization(id: number, payload: Partial<SpecializationPayload>): Promise<Specialization> {
  const { data } = await api.put(`/specializations/${id}`, payload)
  return data.data
}

export async function deleteSpecialization(id: number): Promise<void> {
  await api.delete(`/specializations/${id}`)
}
```

---

## Common error responses

| Status | Meaning |
|---|---|
| `401` | Missing or invalid token |
| `403` | Authenticated but lacks the required permission |
| `404` | Specialization not found |
| `422` | Validation failed — check `errors` object |
| `500` | FK constraint — likely doctors still assigned on delete |
