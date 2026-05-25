# CareQueue API – User Management Integration Guide

This project currently has **partial** user management endpoints:

- **Auth** (login/me/logout)
- **Admin invitations** (invite-by-email token + accept)
- **Users CRUD** (`/api/users`)
- **RBAC user access** (view/sync a user’s roles + direct permissions)

All `/api/users` endpoints are permission-gated: only users with the matching `users.*` permissions can access them.

---

## Base configuration

- API base URL example: `http://localhost:8000`
- All routes are prefixed with `/api`.
- Auth: **Sanctum personal access tokens** (Bearer).

### Headers

For protected endpoints:

- `Authorization: Bearer <token>`
- `Accept: application/json`

---

## 1) Authentication (required for protected user-management endpoints)

### POST `/api/auth/login`

Request:

```json
{ "login": "admin@example.com", "password": "password" }
```

Response `200`:

```json
{
  "token": "1|<LONG_TOKEN>",
  "user": {
    "id": 1,
    "role": "super_admin",
    "name": "Super Admin",
    "username": "superadmin",
    "email": "admin@example.com",
    "mobile": null,
    "google_id": null,
    "avatar_url": null,
    "is_active": true,
    "created_at": "2026-04-26T10:00:00.000000Z",
    "updated_at": "2026-04-26T10:00:00.000000Z"
  }
}
```

### GET `/api/auth/me`

Response `200`:

```json
{
  "user": { "id": 1, "email": "admin@example.com", "username": "superadmin", "role": "super_admin" },
  "roles": ["super_admin"],
  "permissions": ["roles.view", "permissions.view"],
  "direct_permissions": []
}
```

### POST `/api/auth/logout`

Response `200`:

```json
{ "message": "Logged out." }
```

---

## 2) Admin invitations (creates admins via email token)

### POST `/api/admin/invitations` (protected)

Requires permission: `invite_admins`.

Request:

```json
{ "email": "invited.admin@example.com" }
```

Response `200`:

```json
{ "message": "Invitation sent." }
```

### GET `/api/admin/invitations/{token}` (public)

Response `200`:

```json
{
  "valid": true,
  "email": "invited.admin@example.com",
  "expires_at": "2026-04-28T10:00:00.000000Z"
}
```

Response `404` (invalid/expired/used):

```json
{ "valid": false }
```

### POST `/api/admin/invitations/accept` (public)

Request:

```json
{
  "token": "<INVITE_TOKEN_FROM_URL>",
  "username": "newadmin",
  "password": "StrongPassword123!",
  "name": "New Admin"
}
```

Response `200`:

```json
{
  "message": "Invitation accepted.",
  "user": {
    "id": 12,
    "role": "admin",
    "name": "New Admin",
    "username": "newadmin",
    "email": "invited.admin@example.com",
    "is_active": true,
    "created_at": "2026-04-26T10:00:00.000000Z",
    "updated_at": "2026-04-26T10:00:00.000000Z"
  }
}
```

---

## 3) RBAC user access (view/sync roles + direct permissions)

All endpoints below are protected and require permission: `users.edit_access`.

### GET `/api/rbac/users/{user}/access`

Response `200`:

```json
{
  "data": {
    "user": {
      "id": 12,
      "role": "admin",
      "name": "New Admin",
      "username": "newadmin",
      "email": "invited.admin@example.com",
      "is_active": true,
      "created_at": "2026-04-26T10:00:00.000000Z",
      "updated_at": "2026-04-26T10:00:00.000000Z"
    },
    "roles": ["admin"],
    "permissions": ["roles.view", "permissions.view"],
    "direct_permissions": []
  }
}
```

### PUT `/api/rbac/users/{user}/roles`

Request:

```json
{ "roles": ["admin"] }
```

Response `200`: same shape as `GET /access`.

---

## 4) Users CRUD (`/api/users`)

All endpoints below are protected and permission-gated:

- `GET /api/users` + `GET /api/users/{user}` require: `users.view`
- `POST /api/users` requires: `users.create`
- `PUT/PATCH /api/users/{user}` requires: `users.edit`
- `DELETE /api/users/{user}` requires: `users.delete`

### GET `/api/users`

Query params:

- `per_page` (default 15, max 100)
- `q` (optional search: email/mobile/username/name)

Response `200` (Laravel paginator shape):

```json
{
  "current_page": 1,
  "data": [
    {
      "id": 12,
      "role": "admin",
      "name": "New Admin",
      "username": "newadmin",
      "email": "invited.admin@example.com",
      "mobile": null,
      "google_id": null,
      "avatar_url": null,
      "is_active": true,
      "created_at": "2026-04-26T10:00:00.000000Z",
      "updated_at": "2026-04-26T10:00:00.000000Z"
    }
  ],
  "first_page_url": "http://localhost:8000/api/users?page=1",
  "from": 1,
  "last_page": 1,
  "last_page_url": "http://localhost:8000/api/users?page=1",
  "links": [],
  "next_page_url": null,
  "path": "http://localhost:8000/api/users",
  "per_page": 15,
  "prev_page_url": null,
  "to": 1,
  "total": 1
}
```

### POST `/api/users`

Request body:

```json
{
  "role": "admin",
  "name": "Jane Admin",
  "username": "janeadmin",
  "email": "jane.admin@example.com",
  "mobile": null,
  "is_active": true,
  "password": "StrongPassword123!",
  "password_confirmation": "StrongPassword123!"
}
```

Response `201`:

```json
{ "data": { "id": 99, "role": "admin", "username": "janeadmin", "email": "jane.admin@example.com", "is_active": true } }
```

Note: creating `role=super_admin` is blocked unless the caller is `super_admin`.

### GET `/api/users/{user}`

Response `200`:

```json
{ "data": { "id": 12, "role": "admin", "username": "newadmin", "email": "invited.admin@example.com", "is_active": true } }
```

### PUT/PATCH `/api/users/{user}`

Example request (partial update is supported via PATCH too):

```json
{
  "name": "Updated Name",
  "is_active": false
}
```

To change password:

```json
{
  "password": "NewStrongPassword123!",
  "password_confirmation": "NewStrongPassword123!"
}
```

Response `200`:

```json
{ "data": { "id": 12, "role": "admin", "username": "newadmin", "email": "invited.admin@example.com", "is_active": false } }
```

### DELETE `/api/users/{user}`

Response `204` (empty body).

### PUT `/api/rbac/users/{user}/permissions`

Request:

```json
{ "permissions": ["users.edit_access"] }
```

Response `200`: same shape as `GET /access`.

---

## 5) Copy/paste Axios helpers (drop-in)

```ts
import axios from 'axios'

export const api = axios.create({
  baseURL: `${import.meta.env.VITE_API_BASE_URL}/api`,
  headers: { Accept: 'application/json' },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('cq_token')
  if (token) {
    config.headers = config.headers ?? {}
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

export async function login(login: string, password: string) {
  const { data } = await api.post('/auth/login', { login, password })
  localStorage.setItem('cq_token', data.token)
  return data
}

export async function me() {
  const { data } = await api.get('/auth/me')
  return data
}

export async function inviteAdmin(email: string) {
  const { data } = await api.post('/admin/invitations', { email })
  return data
}

export async function getInvite(token: string) {
  const { data } = await api.get(`/admin/invitations/${token}`)
  return data
}

export async function acceptInvite(payload: { token: string; username: string; password: string; name?: string }) {
  const { data } = await api.post('/admin/invitations/accept', payload)
  return data
}

export async function getUserAccess(userId: number) {
  const { data } = await api.get(`/rbac/users/${userId}/access`)
  return data.data
}

export async function listUsers(params?: { q?: string; per_page?: number; page?: number }) {
  const { data } = await api.get('/users', { params })
  return data
}

export async function getUser(id: number) {
  const { data } = await api.get(`/users/${id}`)
  return data.data
}

export async function createUser(payload: {
  role?: 'super_admin' | 'admin' | 'doctor' | 'patient'
  name?: string | null
  username: string
  email?: string | null
  mobile?: string | null
  avatar_url?: string | null
  is_active?: boolean
  password: string
  password_confirmation: string
}) {
  const { data } = await api.post('/users', payload)
  return data.data
}

export async function updateUser(
  id: number,
  payload: Partial<{
    role: 'super_admin' | 'admin' | 'doctor' | 'patient' | null
    name: string | null
    username: string
    email: string | null
    mobile: string | null
    avatar_url: string | null
    is_active: boolean
    password: string | null
    password_confirmation: string | null
  }>
) {
  const { data } = await api.put(`/users/${id}`, payload)
  return data.data
}

export async function deleteUser(id: number) {
  await api.delete(`/users/${id}`)
}

export async function syncUserRoles(userId: number, roles: string[]) {
  const { data } = await api.put(`/rbac/users/${userId}/roles`, { roles })
  return data.data
}

export async function syncUserPermissions(userId: number, permissions: string[]) {
  const { data } = await api.put(`/rbac/users/${userId}/permissions`, { permissions })
  return data.data
}
```

---

## Missing (if you meant full “User Management”)

If you want typical admin user management screens, you probably also want endpoints like:

- `GET /api/users` (list/paginate/search)
- `GET /api/users/{user}`
- `PATCH /api/users/{user}` (name, username, mobile, `is_active`)
- `POST /api/users` (create non-invited users) and/or password reset flows

If you tell me which of these you want (and who can do what), I can implement them with permission gates and add the matching integration guide.
