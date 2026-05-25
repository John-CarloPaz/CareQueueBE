# CareQueue Frontend (Vue + Vite)

This document covers **Authentication**, **Admin Invitation Accept**, and **RBAC (Roles & Permissions CRUD)** against the existing CareQueue backend.

## Assumptions

- Backend base URL is something like `http://localhost:8000`.
- All API routes below are prefixed with `/api`.
- Auth is **Laravel Sanctum personal access tokens**.
- Protected endpoints require header: `Authorization: Bearer <token>`.

---

## 1) Vue + Vite setup (minimal)

### Install

```bash
npm create vite@latest carequeue-fe -- --template vue
cd carequeue-fe
npm install
npm install axios vue-router@4 pinia
```

### Environment

Create `.env`:

```env
VITE_API_BASE_URL=http://localhost:8000
```

---

## 2) HTTP client (Axios)

Create `src/api/http.ts`:

```ts
import axios from 'axios'

export const api = axios.create({
  baseURL: `${import.meta.env.VITE_API_BASE_URL}/api`,
  headers: {
    Accept: 'application/json',
  },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('cq_token')
  if (token) {
    config.headers = config.headers ?? {}
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (r) => r,
  (err) => {
    if (err?.response?.status === 401) {
      localStorage.removeItem('cq_token')
    }
    return Promise.reject(err)
  }
)
```

---

## 3) Authentication

### Endpoints

#### POST `/api/auth/login`

Request body:

```json
{
  "login": "admin@example.com",
  "password": "password"
}
```

Success response `200`:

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

Failure response `401`:

```json
{ "message": "Invalid credentials." }
```

#### GET `/api/auth/me`

Headers:

- `Authorization: Bearer <token>`

Success response `200`:

```json
{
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
  },
  "roles": ["super_admin"],
  "permissions": ["roles.view", "permissions.view"],
  "direct_permissions": []
}
```

#### POST `/api/auth/logout`

Headers:

- `Authorization: Bearer <token>`

Success response `200`:

```json
{ "message": "Logged out." }
```

### Minimal auth store (Pinia)

Create `src/stores/auth.ts`:

```ts
import { defineStore } from 'pinia'
import { api } from '@/api/http'

export type User = {
  id: number
  role: string | null
  name: string | null
  username: string | null
  email: string
  mobile: string | null
  google_id: string | null
  avatar_url: string | null
  is_active: boolean
  created_at: string
  updated_at: string
}

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null as User | null,
    token: localStorage.getItem('cq_token') as string | null,
  }),
  actions: {
    async login(login: string, password: string) {
      const { data } = await api.post('/auth/login', { login, password })
      this.token = data.token
      localStorage.setItem('cq_token', data.token)
      this.user = data.user
    },
    async me() {
      const { data } = await api.get('/auth/me')
      this.user = data.user
    },
    async logout() {
      await api.post('/auth/logout')
      this.user = null
      this.token = null
      localStorage.removeItem('cq_token')
    },
  },
})
```

---

## 4) Admin Invitations

There are **two** frontend flows:

1) **Accept invite** (public pages): invited admin clicks a token link and sets username/password.
2) **Send invite** (admin-only): authenticated user with permission `invite_admins` creates invites.

### 4.1 Accept Invite UI

Frontend route (as requested):

- `/admin/invitations/accept?token=...`

Recommended approach:

1) Load token from query string.
2) Call `GET /api/admin/invitations/{token}` to validate and show invited email.
3) On submit, call `POST /api/admin/invitations/accept`.

#### GET `/api/admin/invitations/{token}`

Success response `200` (valid token):

```json
{
  "valid": true,
  "email": "invited.admin@example.com",
  "expires_at": "2026-04-28T10:00:00.000000Z"
}
```

Failure response `404` (invalid/expired/used token):

```json
{ "valid": false }
```

#### POST `/api/admin/invitations/accept`

Request body:

```json
{
  "token": "<INVITE_TOKEN_FROM_URL>",
  "username": "newadmin",
  "password": "StrongPassword123!",
  "name": "New Admin"
}
```

Success response `200`:

```json
{
  "message": "Invitation accepted.",
  "user": {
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
}
```

Validation error response `422` (Laravel standard):

```json
{
  "message": "The username field is required.",
  "errors": {
    "username": ["The username field is required."]
  }
}
```

### 4.2 Send Invite (admin-only)

#### POST `/api/admin/invitations`

Headers:

- `Authorization: Bearer <token>`

Request body:

```json
{ "email": "invited.admin@example.com" }
```

Success response `200`:

```json
{ "message": "Invitation sent." }
```

If user lacks permission, expect `403`.

---

## 5) RBAC (Roles & Permissions CRUD)

All RBAC endpoints:

- Require: `Authorization: Bearer <token>`
- Are permission-gated via spatie middleware:
  - Roles: `roles.view`, `roles.create`, `roles.edit`, `roles.delete`
  - Permissions: `permissions.view`, `permissions.create`, `permissions.edit`, `permissions.delete`
  - User access: `users.edit_access`

### 5.1 Permissions CRUD

#### GET `/api/rbac/permissions`

Query params:

- `per_page` (default 50, max 200)
- `q` (optional search)

Success response `200` (Laravel paginator shape):

```json
{
  "current_page": 1,
  "data": [
    {
      "id": 1,
      "name": "roles.view",
      "guard_name": "sanctum",
      "created_at": "2026-04-26T10:00:00.000000Z",
      "updated_at": "2026-04-26T10:00:00.000000Z"
    }
  ],
  "first_page_url": "http://localhost:8000/api/rbac/permissions?page=1",
  "from": 1,
  "last_page": 1,
  "last_page_url": "http://localhost:8000/api/rbac/permissions?page=1",
  "links": [
    {
      "url": null,
      "label": "&laquo; Previous",
      "active": false
    },
    {
      "url": "http://localhost:8000/api/rbac/permissions?page=1",
      "label": "1",
      "active": true
    },
    {
      "url": null,
      "label": "Next &raquo;",
      "active": false
    }
  ],
  "next_page_url": null,
  "path": "http://localhost:8000/api/rbac/permissions",
  "per_page": 50,
  "prev_page_url": null,
  "to": 1,
  "total": 1
}
```

#### POST `/api/rbac/permissions`

Request body:

```json
{ "name": "patients.view" }
```

Success response `201`:

```json
{
  "data": {
    "id": 123,
    "name": "patients.view",
    "guard_name": "sanctum",
    "created_at": "2026-04-26T10:00:00.000000Z",
    "updated_at": "2026-04-26T10:00:00.000000Z"
  }
}
```

#### GET `/api/rbac/permissions/{permission}`

Success response `200`:

```json
{
  "data": {
    "id": 123,
    "name": "patients.view",
    "guard_name": "sanctum",
    "created_at": "2026-04-26T10:00:00.000000Z",
    "updated_at": "2026-04-26T10:00:00.000000Z"
  }
}
```

#### PUT/PATCH `/api/rbac/permissions/{permission}`

Request body:

```json
{ "name": "patients.read" }
```

Success response `200`:

```json
{
  "data": {
    "id": 123,
    "name": "patients.read",
    "guard_name": "sanctum",
    "created_at": "2026-04-26T10:00:00.000000Z",
    "updated_at": "2026-04-26T10:00:00.000000Z"
  }
}
```

#### DELETE `/api/rbac/permissions/{permission}`

Success response `204` (empty body).

---

## 5.A) RBAC Frontend Implementation (Vue)

This section shows a minimal, working implementation for:

- List/Create/Edit/Delete **Roles**
- List/Create/Edit/Delete **Permissions**
- View/Sync a user’s roles + direct permissions

### 5.A.1 API helpers

Create `src/api/rbac.ts`:

```ts
import { api } from '@/api/http'

export type PermissionDto = {
  id: number
  name: string
  guard_name: string
  created_at: string | null
  updated_at: string | null
}

export type RoleDto = {
  id: number
  name: string
  guard_name: string
  created_at: string | null
  updated_at: string | null
  permissions?: PermissionDto[]
}

export type Paginator<T> = {
  current_page: number
  data: T[]
  first_page_url: string | null
  from: number | null
  last_page: number
  last_page_url: string | null
  links: Array<{ url: string | null; label: string; active: boolean }>
  next_page_url: string | null
  path: string
  per_page: number
  prev_page_url: string | null
  to: number | null
  total: number
}

export async function listRoles(params?: { q?: string; per_page?: number; page?: number }) {
  const { data } = await api.get<Paginator<RoleDto>>('/rbac/roles', { params })
  return data
}

export async function getRole(id: number) {
  const { data } = await api.get<{ data: RoleDto }>(`/rbac/roles/${id}`)
  return data.data
}

export async function createRole(payload: { name: string; permissions?: string[] }) {
  const { data } = await api.post<{ data: RoleDto }>('/rbac/roles', payload)
  return data.data
}

export async function updateRole(id: number, payload: { name?: string; permissions?: string[] }) {
  const { data } = await api.put<{ data: RoleDto }>(`/rbac/roles/${id}`, payload)
  return data.data
}

export async function deleteRole(id: number) {
  await api.delete(`/rbac/roles/${id}`)
}

export async function listPermissions(params?: { q?: string; per_page?: number; page?: number }) {
  const { data } = await api.get<Paginator<PermissionDto>>('/rbac/permissions', { params })
  return data
}

export async function createPermission(payload: { name: string }) {
  const { data } = await api.post<{ data: PermissionDto }>('/rbac/permissions', payload)
  return data.data
}

export async function updatePermission(id: number, payload: { name: string }) {
  const { data } = await api.put<{ data: PermissionDto }>(`/rbac/permissions/${id}`, payload)
  return data.data
}

export async function deletePermission(id: number) {
  await api.delete(`/rbac/permissions/${id}`)
}

export type UserAccessDto = {
  user: any
  roles: string[]
  permissions: string[]
  direct_permissions: string[]
}

export async function getUserAccess(userId: number) {
  const { data } = await api.get<{ data: UserAccessDto }>(`/rbac/users/${userId}/access`)
  return data.data
}

export async function syncUserRoles(userId: number, roles: string[]) {
  const { data } = await api.put<{ data: UserAccessDto }>(`/rbac/users/${userId}/roles`, { roles })
  return data.data
}

export async function syncUserPermissions(userId: number, permissions: string[]) {
  const { data } = await api.put<{ data: UserAccessDto }>(`/rbac/users/${userId}/permissions`, { permissions })
  return data.data
}
```

### 5.A.2 Permissions page

Create `src/views/rbac/PermissionsView.vue`:

```vue
<script setup lang="ts">
import { ref, onMounted } from 'vue'
import {
  listPermissions,
  createPermission,
  updatePermission,
  deletePermission,
  type PermissionDto,
} from '@/api/rbac'

const q = ref('')
const items = ref<PermissionDto[]>([])
const loading = ref(false)
const error = ref<string | null>(null)

const newName = ref('')

async function load() {
  loading.value = true
  error.value = null
  try {
    const page = await listPermissions({ q: q.value || undefined, per_page: 100 })
    items.value = page.data
  } catch (e: any) {
    error.value = e?.response?.data?.message ?? 'Failed to load permissions.'
  } finally {
    loading.value = false
  }
}

async function onCreate() {
  if (!newName.value.trim()) return
  await createPermission({ name: newName.value.trim() })
  newName.value = ''
  await load()
}

async function onRename(p: PermissionDto) {
  const name = prompt('New permission name', p.name)
  if (!name) return
  await updatePermission(p.id, { name })
  await load()
}

async function onDelete(p: PermissionDto) {
  if (!confirm(`Delete permission: ${p.name}?`)) return
  await deletePermission(p.id)
  await load()
}

onMounted(load)
</script>

<template>
  <div style="max-width: 900px; margin: 0 auto; padding: 24px;">
    <h1>Permissions</h1>

    <div style="display:flex; gap: 12px; margin: 12px 0;">
      <input v-model="q" placeholder="Search" @keyup.enter="load" />
      <button @click="load">Search</button>
    </div>

    <div style="display:flex; gap: 12px; margin: 12px 0;">
      <input v-model="newName" placeholder="permission.name" />
      <button @click="onCreate">Create</button>
    </div>

    <p v-if="loading">Loading...</p>
    <p v-if="error" style="color:red">{{ error }}</p>

    <table v-if="!loading" border="1" cellpadding="8" cellspacing="0" style="width:100%">
      <thead>
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>Guard</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="p in items" :key="p.id">
          <td>{{ p.id }}</td>
          <td>{{ p.name }}</td>
          <td>{{ p.guard_name }}</td>
          <td style="display:flex; gap:8px;">
            <button @click="onRename(p)">Rename</button>
            <button @click="onDelete(p)">Delete</button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
```

### 5.A.3 Roles page (create/update role with permissions)

Create `src/views/rbac/RolesView.vue`:

```vue
<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import {
  listRoles,
  createRole,
  updateRole,
  deleteRole,
  listPermissions,
  type RoleDto,
} from '@/api/rbac'

const q = ref('')
const roles = ref<RoleDto[]>([])
const permissions = ref<string[]>([])
const loading = ref(false)
const error = ref<string | null>(null)

const newRoleName = ref('')
const newRolePermissions = ref<string[]>([])

const permissionOptions = computed(() => permissions.value.slice().sort())

async function load() {
  loading.value = true
  error.value = null
  try {
    const [rolesPage, permsPage] = await Promise.all([
      listRoles({ q: q.value || undefined, per_page: 100 }),
      listPermissions({ per_page: 200 }),
    ])
    roles.value = rolesPage.data
    permissions.value = permsPage.data.map((p) => p.name)
  } catch (e: any) {
    error.value = e?.response?.data?.message ?? 'Failed to load roles.'
  } finally {
    loading.value = false
  }
}

async function onCreate() {
  if (!newRoleName.value.trim()) return
  await createRole({ name: newRoleName.value.trim(), permissions: newRolePermissions.value })
  newRoleName.value = ''
  newRolePermissions.value = []
  await load()
}

async function onEdit(role: RoleDto) {
  const name = prompt('Role name', role.name)
  if (!name) return
  // Minimal: update name only. (If you want a full editor UI, we can add it.)
  await updateRole(role.id, { name })
  await load()
}

async function onDelete(role: RoleDto) {
  if (!confirm(`Delete role: ${role.name}?`)) return
  await deleteRole(role.id)
  await load()
}

onMounted(load)
</script>

<template>
  <div style="max-width: 900px; margin: 0 auto; padding: 24px;">
    <h1>Roles</h1>

    <div style="display:flex; gap: 12px; margin: 12px 0;">
      <input v-model="q" placeholder="Search" @keyup.enter="load" />
      <button @click="load">Search</button>
    </div>

    <h2>Create role</h2>
    <div style="display:flex; flex-direction:column; gap: 8px; margin: 12px 0;">
      <input v-model="newRoleName" placeholder="role name" />

      <label>Permissions</label>
      <select v-model="newRolePermissions" multiple size="10">
        <option v-for="p in permissionOptions" :key="p" :value="p">{{ p }}</option>
      </select>

      <button @click="onCreate">Create</button>
    </div>

    <p v-if="loading">Loading...</p>
    <p v-if="error" style="color:red">{{ error }}</p>

    <table v-if="!loading" border="1" cellpadding="8" cellspacing="0" style="width:100%">
      <thead>
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>Guard</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="r in roles" :key="r.id">
          <td>{{ r.id }}</td>
          <td>{{ r.name }}</td>
          <td>{{ r.guard_name }}</td>
          <td style="display:flex; gap:8px;">
            <button @click="onEdit(r)">Edit</button>
            <button @click="onDelete(r)">Delete</button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
```

### 5.A.4 User access page (assign roles + direct permissions)

Create `src/views/rbac/UserAccessView.vue`:

```vue
<script setup lang="ts">
import { ref, onMounted } from 'vue'
import {
  getUserAccess,
  syncUserRoles,
  syncUserPermissions,
  listRoles,
  listPermissions,
} from '@/api/rbac'

const userId = ref<number>(12) // replace with route param in real app

const loading = ref(false)
const error = ref<string | null>(null)

const rolesAll = ref<string[]>([])
const permissionsAll = ref<string[]>([])

const selectedRoles = ref<string[]>([])
const selectedDirectPermissions = ref<string[]>([])

async function load() {
  loading.value = true
  error.value = null
  try {
    const [access, rolesPage, permsPage] = await Promise.all([
      getUserAccess(userId.value),
      listRoles({ per_page: 100 }),
      listPermissions({ per_page: 200 }),
    ])

    rolesAll.value = rolesPage.data.map((r) => r.name)
    permissionsAll.value = permsPage.data.map((p) => p.name)

    selectedRoles.value = access.roles
    selectedDirectPermissions.value = access.direct_permissions
  } catch (e: any) {
    error.value = e?.response?.data?.message ?? 'Failed to load user access.'
  } finally {
    loading.value = false
  }
}

async function saveRoles() {
  await syncUserRoles(userId.value, selectedRoles.value)
  await load()
}

async function saveDirectPermissions() {
  await syncUserPermissions(userId.value, selectedDirectPermissions.value)
  await load()
}

onMounted(load)
</script>

<template>
  <div style="max-width: 900px; margin: 0 auto; padding: 24px;">
    <h1>User Access</h1>

    <div style="display:flex; gap: 12px; align-items:center;">
      <label>User ID</label>
      <input type="number" v-model.number="userId" style="width:120px" />
      <button @click="load">Load</button>
    </div>

    <p v-if="loading">Loading...</p>
    <p v-if="error" style="color:red">{{ error }}</p>

    <h2>Roles</h2>
    <select v-model="selectedRoles" multiple size="8" style="width: 100%">
      <option v-for="r in rolesAll" :key="r" :value="r">{{ r }}</option>
    </select>
    <button style="margin-top: 8px" @click="saveRoles">Save roles</button>

    <h2 style="margin-top: 24px">Direct Permissions</h2>
    <select v-model="selectedDirectPermissions" multiple size="10" style="width: 100%">
      <option v-for="p in permissionsAll" :key="p" :value="p">{{ p }}</option>
    </select>
    <button style="margin-top: 8px" @click="saveDirectPermissions">Save direct permissions</button>
  </div>
</template>
```

### 5.A.5 Router wiring

If you want to navigate to the user access page, add a route like:

```ts
// src/router/index.ts
{ path: '/rbac/users/:id/access', component: () => import('@/views/rbac/UserAccessView.vue') }
```

Then in `UserAccessView.vue` replace the hardcoded `userId` with `useRoute()`.

---

### 5.2 Roles CRUD

#### GET `/api/rbac/roles`

Query params:

- `per_page` (default 15, max 100)
- `q` (optional search)

Success response `200` (Laravel paginator shape):

```json
{
  "current_page": 1,
  "data": [
    {
      "id": 1,
      "name": "super_admin",
      "guard_name": "sanctum",
      "created_at": "2026-04-26T10:00:00.000000Z",
      "updated_at": "2026-04-26T10:00:00.000000Z"
    }
  ],
  "first_page_url": "http://localhost:8000/api/rbac/roles?page=1",
  "from": 1,
  "last_page": 1,
  "last_page_url": "http://localhost:8000/api/rbac/roles?page=1",
  "links": [
    {
      "url": null,
      "label": "&laquo; Previous",
      "active": false
    },
    {
      "url": "http://localhost:8000/api/rbac/roles?page=1",
      "label": "1",
      "active": true
    },
    {
      "url": null,
      "label": "Next &raquo;",
      "active": false
    }
  ],
  "next_page_url": null,
  "path": "http://localhost:8000/api/rbac/roles",
  "per_page": 15,
  "prev_page_url": null,
  "to": 1,
  "total": 1
}
```

#### POST `/api/rbac/roles`

Request body:

```json
{
  "name": "admin",
  "permissions": ["roles.view", "permissions.view"]
}
```

Success response `201`:

```json
{
  "data": {
    "id": 10,
    "name": "admin",
    "guard_name": "sanctum",
    "created_at": "2026-04-26T10:00:00.000000Z",
    "updated_at": "2026-04-26T10:00:00.000000Z",
    "permissions": [
      {
        "id": 1,
        "name": "roles.view",
        "guard_name": "sanctum",
        "created_at": "2026-04-26T10:00:00.000000Z",
        "updated_at": "2026-04-26T10:00:00.000000Z"
      }
    ]
  }
}
```

#### GET `/api/rbac/roles/{role}`

Success response `200`:

```json
{
  "data": {
    "id": 10,
    "name": "admin",
    "guard_name": "sanctum",
    "created_at": "2026-04-26T10:00:00.000000Z",
    "updated_at": "2026-04-26T10:00:00.000000Z",
    "permissions": [
      {
        "id": 1,
        "name": "roles.view",
        "guard_name": "sanctum",
        "created_at": "2026-04-26T10:00:00.000000Z",
        "updated_at": "2026-04-26T10:00:00.000000Z"
      }
    ]
  }
}
```

#### PUT/PATCH `/api/rbac/roles/{role}`

Request body (either or both fields allowed):

```json
{
  "name": "admin",
  "permissions": ["roles.view", "permissions.view", "users.edit_access"]
}
```

Success response `200`:

```json
{
  "data": {
    "id": 10,
    "name": "admin",
    "guard_name": "sanctum",
    "created_at": "2026-04-26T10:00:00.000000Z",
    "updated_at": "2026-04-26T10:00:00.000000Z",
    "permissions": [
      {
        "id": 1,
        "name": "roles.view",
        "guard_name": "sanctum",
        "created_at": "2026-04-26T10:00:00.000000Z",
        "updated_at": "2026-04-26T10:00:00.000000Z"
      }
    ]
  }
}
```

#### DELETE `/api/rbac/roles/{role}`

Success response `204` (empty body).

---

### 5.3 User roles/permissions assignment

#### GET `/api/rbac/users/{user}/access`

Success response `200`:

```json
{
  "data": {
    "user": {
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
    },
    "roles": ["admin"],
    "permissions": ["roles.view", "permissions.view"],
    "direct_permissions": []
  }
}
```

#### PUT `/api/rbac/users/{user}/roles`

Request body:

```json
{ "roles": ["admin"] }
```

Success response `200`: same shape as **GET** `/access`.

#### PUT `/api/rbac/users/{user}/permissions`

Request body:

```json
{ "permissions": ["users.edit_access"] }
```

Success response `200`: same shape as **GET** `/access`.

---

## 6) Minimal Vue Router wiring

Create `src/router/index.ts`:

```ts
import { createRouter, createWebHistory } from 'vue-router'

import LoginView from '@/views/LoginView.vue'
import AcceptInviteView from '@/views/AcceptInviteView.vue'
import RolesView from '@/views/rbac/RolesView.vue'
import PermissionsView from '@/views/rbac/PermissionsView.vue'

export const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/login', component: LoginView },
    { path: '/admin/invitations/accept', component: AcceptInviteView },
    { path: '/rbac/roles', component: RolesView },
    { path: '/rbac/permissions', component: PermissionsView },
  ],
})
```

Guarding pages is optional, but typically you’d redirect to `/login` when there is no token.

---

## 7) Notes (important)

- **Do not** embed secrets in the frontend. Only store the API base URL.
- If an endpoint returns `403`, it’s usually because the logged-in user lacks the required permission.
- `204` responses have **no JSON body**; handle that in Axios calls.
