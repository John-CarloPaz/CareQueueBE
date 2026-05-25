# CareQueue – Dashboard API Integration Guide

> **Scope:** Read-only stats, monthly appointment breakdowns, and notification management for the Admin/Doctor dashboard.

---

## Base configuration

```
Base URL : http://localhost:8000
Prefix   : /api/dashboard
Auth     : Laravel Sanctum – Bearer token
```

### Required headers (all endpoints)

```
Authorization: Bearer <token>
Accept:        application/json
Content-Type:  application/json
```

---

## Access control

All dashboard endpoints require a valid Sanctum token and one of the following roles:

| Role          | Data scope                              |
|---------------|-----------------------------------------|
| `super_admin` | System-wide (all doctors, patients, appointments) |
| `admin`       | System-wide (all doctors, patients, appointments) |
| `doctor`      | Scoped to the authenticated doctor's own appointments only |

Requests from users with other roles (e.g. `patient`) will receive `403 Forbidden`.

---

## Endpoints

---

### 1. GET /api/dashboard/stats

Returns summary counts for the hero stat cards.

**Admin / super_admin response** — includes doctor and patient totals:

```json
{
  "data": {
    "doctors": {
      "total": 25,
      "in": 12,
      "out": 13
    },
    "patients": {
      "total": 150
    },
    "appointments": {
      "total": 45,
      "pending": 10,
      "approved": 5,
      "arrived": 2,
      "completed": 20,
      "cancelled": 8
    }
  }
}
```

**Doctor response** — only their own appointment counts (no `doctors` or `patients` keys):

```json
{
  "data": {
    "appointments": {
      "total": 8,
      "pending": 2,
      "approved": 1,
      "arrived": 1,
      "completed": 3,
      "cancelled": 1
    }
  }
}
```

**Fields reference:**

| Field | Used for |
|---|---|
| `doctors.total` | Hero stat: Total doctors |
| `doctors.in` / `doctors.out` | Hero stat: IN / OUT badge counts |
| `patients.total` | Hero stat: Total patients |
| `appointments.pending` | Hero badge: patients waiting |
| `appointments.*` | Pie chart slice values |

---

### 2. GET /api/dashboard/appointments/monthly

Returns per-day appointment counts broken down by status for a given month. Powers the stacked bar chart.

**Query parameters:**

| Param   | Type    | Required | Description             |
|---------|---------|----------|-------------------------|
| `year`  | integer | Yes      | e.g. `2026`             |
| `month` | integer | Yes      | 1–12, e.g. `5` for May  |

Doctors automatically see only their own appointments. Admins / super_admins see all.

#### Sample request

```
GET /api/dashboard/appointments/monthly?year=2026&month=5
Authorization: Bearer <token>
```

#### Sample response `200 OK`

```json
{
  "year": 2026,
  "month": 5,
  "days": [
    { "day": 1, "total": 0, "pending": 0, "approved": 0, "arrived": 0, "completed": 0, "cancelled": 0 },
    { "day": 2, "total": 3, "pending": 1, "approved": 1, "arrived": 0, "completed": 1, "cancelled": 0 },
    { "day": 3, "total": 5, "pending": 2, "approved": 0, "arrived": 1, "completed": 2, "cancelled": 0 },
    "..."
  ]
}
```

> Every calendar day in the month appears in `days`, even when `total` is 0. The array is always sorted day 1 → last day of the month.

#### Validation error `422`

```json
{
  "message": "The year field is required. (and 1 more error)",
  "errors": {
    "year": ["The year field is required."],
    "month": ["The month field is required."]
  }
}
```

---

### 3. GET /api/dashboard/notifications

Returns paginated notifications for the authenticated user. Includes notifications sent directly to their user account **and** broadcasts addressed to their role(s).

**Query parameters:**

| Param      | Type    | Required | Description                                |
|------------|---------|----------|--------------------------------------------|
| `per_page` | integer | No       | Results per page (default: 15, max: 100)   |
| `page`     | integer | No       | Page number (default: 1)                   |
| `unread`   | boolean | No       | Pass `true` to return only unread items    |

#### Sample request

```
GET /api/dashboard/notifications?per_page=20&unread=true
Authorization: Bearer <token>
```

#### Sample response `200 OK`

```json
{
  "current_page": 1,
  "data": [
    {
      "id": 10,
      "title": "New Appointment Scheduled",
      "body": "Ana Dela Cruz has an appointment on May 10, 2026 at 09:00.",
      "type": "appointment_booked",
      "appointment_id": 42,
      "is_read": false,
      "created_at": "2026-05-08T09:00:00+08:00"
    },
    {
      "id": 9,
      "title": "System Notice",
      "body": "Reminder: Update your schedule for next week.",
      "type": null,
      "appointment_id": null,
      "is_read": true,
      "created_at": "2026-05-07T14:00:00+08:00"
    }
  ],
  "first_page_url": "http://localhost:8000/api/dashboard/notifications?page=1",
  "from": 1,
  "last_page": 3,
  "last_page_url": "http://localhost:8000/api/dashboard/notifications?page=3",
  "next_page_url": "http://localhost:8000/api/dashboard/notifications?page=2",
  "path": "http://localhost:8000/api/dashboard/notifications",
  "per_page": 20,
  "prev_page_url": null,
  "to": 20,
  "total": 42,
  "unread_count": 5
}
```

**Notification object fields:**

| Field            | Type           | Description                                         |
|------------------|----------------|-----------------------------------------------------|
| `id`             | integer        | Notification ID                                     |
| `title`          | string         | Short notification heading                          |
| `body`           | string         | Full notification message                           |
| `type`           | string \| null | Optional category tag (e.g. `appointment_booked`)   |
| `appointment_id` | integer \| null| Linked appointment, if any                          |
| `is_read`        | boolean        | `true` if the user has already read this            |
| `created_at`     | ISO 8601       | When the notification was created                   |

> `unread_count` at the top level always reflects the **total** unread count regardless of the current page or `unread` filter — use it to drive the notification badge.

---

### 4. PUT /api/dashboard/notifications/mark-all-read

Marks all unread notifications visible to the authenticated user as read. Call this when the user clicks "Mark all as read".

**Request body:** none required.

#### Sample request

```
PUT /api/dashboard/notifications/mark-all-read
Authorization: Bearer <token>
```

#### Sample response `200 OK`

```json
{
  "message": "All notifications marked as read."
}
```

---

## Error responses

| Status | Cause                                                  |
|--------|--------------------------------------------------------|
| `401`  | Missing or invalid Bearer token                        |
| `403`  | Authenticated but does not have a required role        |
| `422`  | Validation failed (monthly endpoint — see `errors` object) |

---

## Common frontend patterns

### Load all hero stats on mount

```js
const { data } = await api.get('/dashboard/stats')
const stats = data.data

// Admin: stats.doctors.total, stats.doctors.in, stats.doctors.out
// All:   stats.appointments.pending (waiting badge)
//        stats.appointments (pie chart)
```

### Load the stacked bar chart for the current month

```js
const now = new Date()
const { data } = await api.get('/dashboard/appointments/monthly', {
  params: { year: now.getFullYear(), month: now.getMonth() + 1 }
})
// data.days → array of 28-31 objects, each with day + status counts
```

### Poll for notifications every 30 seconds

```js
async function fetchNotifications() {
  const { data } = await api.get('/dashboard/notifications', {
    params: { per_page: 50 }
  })
  // data.unread_count → badge number
  // data.data         → notification list
}

fetchNotifications()
const interval = setInterval(fetchNotifications, 30_000)
// Remember to clearInterval(interval) on component unmount
```

### Fetch only unread notifications

```js
const { data } = await api.get('/dashboard/notifications', {
  params: { unread: true, per_page: 20 }
})
```

### Mark all notifications as read

```js
await api.put('/dashboard/notifications/mark-all-read')
// Re-fetch notifications to refresh the badge
await fetchNotifications()
```

---

## Notes for the UI

- **Role-aware stats:** Check whether `data.doctors` exists before rendering the doctor stat cards — the key is absent for doctor-role users.
- **`unread_count`** is always the total unread count for the user. Render it as the notification bell badge independently of pagination.
- **`is_read`** drives per-item read/unread styling in the notification dropdown.
- **Monthly days array** is guaranteed to contain exactly one entry per calendar day (1 through the last day of the requested month), always sorted ascending. You can map directly by index offset from day 1.
- All timestamps are returned in **ISO 8601 with timezone offset** (`+08:00`). Use your date library's local parsing rather than `new Date(str)` for correct display.
