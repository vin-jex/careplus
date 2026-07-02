# Hospital Appointment Manager — REST API

Base URL: `http://localhost:8000/wp-json/ham/v1`

## Authentication

- **Same-origin JavaScript (theme/portal pages):** send the header `X-WP-Nonce` with a
  nonce created via `wp_create_nonce( 'wp_rest' )` (localize it into your script).
  The logged-in cookie does the rest — the API automatically scopes data to the
  current user's role.
- **External tools (Postman, etc.):** use Basic Auth with an Application Password
  (wp-admin → Users → Profile → Application Passwords).
- Roles: `administrator` (cap `ham_manage`), `doctor` (cap `ham_doctor`), `patient`.

## Endpoints

### Stats — `GET /stats` (admin or doctor)
Admin gets global dashboard numbers; a doctor gets their own.

```json
{ "role": "admin", "stats": { "patients": 1, "doctors": 1, "departments": 5,
  "appointments": 342, "pending": 14, "approved": 120, "today": 9, "this_month": 298 } }

{ "role": "doctor", "doctor": { "id": 12, "name": "Dr. Sarah Johnson" },
  "stats": { "today": 4, "pending": 2, "this_month": 27, "upcoming": 6 } }
```

### Appointments
- `GET /appointments` — role-scoped list. All roles may filter `?status=`, `?upcoming=1`
  (today onward), `?past=1` (history):
  - admin: everything; extra filters `?date=2026-07-06&doctor_id=12&patient_id=3`
  - doctor: own appointments only
  - patient: own appointments only
- `POST /appointments` (logged-in) — body: `doctor_id`, `date` (YYYY-MM-DD), `time` (HH:MM),
  `reason`, optional `type`. Returns **201** with the appointment, or **400** with a message
  (invalid slot, past date, etc.).
- `PATCH /appointments/{id}` — body: `status`.
  - admin: `approved` | `rejected` | `completed` | `cancelled`
  - patient: `cancelled` only, own pending/approved appointments only (else **403**)

Appointment object:
```json
{ "id": 2, "reference": "APT-26-002",
  "patient": { "id": 3, "name": "Pat Jones" },
  "doctor": { "id": 12, "name": "Dr. Sarah Johnson" },
  "department": { "id": 4, "name": "Pediatrics" },
  "date": "2026-07-06", "time": "10:00",
  "type": "General Consultation", "reason": "Fever and cough",
  "status": "pending", "created_at": "2026-07-02 05:36:33" }
```
Statuses: `pending`, `approved`, `rejected`, `cancelled`, `completed`.
Emails are sent to the patient automatically on booking and status changes.

### Doctors
- `GET /doctors` (public) — `id`, `name`, `bio`, `email`, `phone`, `specialty`,
  `qualification`, `user_id`, `departments[]`, `photo`, `link`.
- `POST /doctors` (admin) — body: `name` (required), `bio`, `email`, `phone`,
  `specialty`, `qualification`, `user_id` (linked doctor account), `departments` (term IDs).
- `PATCH /doctors/{id}` (admin) — any subset of the same fields.
- `DELETE /doctors/{id}` (admin) — moves the profile to trash.

### Departments
- `GET /departments` (public) — `id`, `name`, `description`, `head`, `doctors` (count).
- `POST /departments` (admin) — `name` (required), `description`, `head`.
- `PATCH /departments/{id}` / `DELETE /departments/{id}` (admin).

### Patients — `GET /patients` (admin or doctor)
Admin: all patients, optional `?search=`. Doctor: only patients who have booked with
them. Returns `id`, `name`, `email`, `registered`, `appointments` (count), `last_visit`.

### Profile — `/me` (any logged-in user)
- `GET /me` — `id`, `name`, `email`, `role`, `registered`, and `doctor_profile`
  (the full doctor object, or `null`).
- `PUT /me` — update `name`, `email`, `password` (min 8 chars); doctors may also
  send `phone`, `specialty`, `qualification` for their public profile card.

### Reports — `GET /reports` (admin)
Aggregates for the Reports tab: `totals` (same as /stats), `by_status`, `by_month`
(last 12), `by_department`, `by_doctor` (top 10).

### Slots — `GET /slots?doctor_id=12&date=2026-07-06` (public)
Free 30-minute start times for that doctor/date, already excluding booked and past slots:
```json
{ "doctor_id": 12, "date": "2026-07-06", "slots": ["09:30", "10:30", "11:00"] }
```

### Availability
- `GET /availability?doctor_id=12` (public) — full weekly schedule; `start`/`end` are
  `null` on days off. A logged-in doctor can omit `doctor_id` to get their own.
- `PUT /availability` (doctor; admin may pass `doctor_id`) — body:
```json
{ "schedule": [ { "weekday": 1, "start": "09:00", "end": "16:00" },
                { "weekday": 2, "start": "10:00", "end": "15:00" } ] }
```
Weekdays: 0 = Sunday … 6 = Saturday. Omitted days become unavailable. Returns the saved schedule.

### Contact messages
- `POST /messages` (public) — body: `name`, `email`, `message` (required), `phone`, `subject`.
- `GET /messages` (admin) — inbox, newest first.

## Also available (WordPress core API — covers the remaining admin tabs)
- **News & Announcements tab:** `wp-json/wp/v2/posts` — full CRUD for admins/editors
- **Services tab:** `wp-json/wp/v2/ham_service` — full CRUD for admins
- **Users tab:** `wp-json/wp/v2/users` — list/create/edit/delete users, assign roles
  (`?roles=patient`, body `{"roles":["doctor"]}`); admins only
- Search: `GET /wp-json/wp/v2/search?search=term`
- Login/registration/password reset: standard `wp-login.php` flows
