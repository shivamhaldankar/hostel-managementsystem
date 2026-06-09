# Architecture

## Application style

This is a server-rendered PHP application with a simple page/action split.

- `pages/` renders HTML views
- `actions/` handles POST requests and database writes
- `config/` contains shared infrastructure classes
- `includes/` contains shared layout fragments

## Request flow

1. Browser requests a page under `pages/`
2. The page loads `config/config.php`
3. `config.php` starts the session, creates the database object, and initializes the session manager
4. Protected pages call `validateSession()`
5. Pages query the database and render HTML
6. Forms post to an `actions/` script
7. The action validates input, writes through `Database.php`, then redirects back

## Core classes

### `config/Database.php`

- Wraps MySQLi
- Uses prepared statements for reads and writes
- Provides `query()`, `getRow()`, `execute()`, and transaction helpers
- Now guards against null connection use when MySQL is unavailable

### `config/SessionManager.php`

- Creates and destroys sessions
- Regenerates session IDs on login
- Tracks `user_id`, `email`, `full_name`, `role`, and `auth_type`
- Validates session timeout, IP address, and user agent
- Supports exact-role checks and explicit multi-role checks

### `config/SecurityHelper.php`

- Password hashing and verification
- Basic input sanitization helpers
- Output encoding helpers
- Audit log helper
- CSRF request validation helper
- Login throttling helper for repeated sign-in failures

## Authentication architecture

### Staff/admin path

- Source table: `users`
- Roles: `admin`, `staff`
- Login page: `pages/login.php`

### Student path

- Source table: `students`
- Session role: `student`
- Login page: `pages/student-login.php`

### Shared login processor

`actions/login_process.php`:

1. Accepts `login` and `password`
2. Tries a staff/admin lookup when the login value is a valid email
3. Falls back to student lookup by email or registration number
4. Creates the session through `SessionManager`

## Role behavior

### Admin

- Full access to dashboard, students, rooms, allocations, payments, complaints, and room change requests

### Staff

- Can authenticate and access general authenticated pages
- Complaint register is available
- Payment history is available
- Room change request desk is available
- Reports are available
- Student, room, and allocation management remain admin-only

### Student

- Can sign in
- Sees a student-focused dashboard and profile
- Can view room details
- Can submit complaints and track complaint status
- Can view payment history and upload payment proof for recorded payments
- Can submit room change requests and track their status

## Data model notes

- `users` and `students` are separate account sources
- `room_allocations` links students to rooms
- `payments` links to allocations
- `complaints` links to students and rooms and now supports student-owned records
- `room_change_requests` links students to their current room and reviewer
- `audit_logs` tracks system events for user-based operations

## Reliability and recovery

- Room allocation and checkout use transactions for occupancy consistency
- State-changing forms now use CSRF tokens
- Login endpoints use throttling to slow repeated credential attacks
- Database recovery scripts are documented in `RECOVERY.md`

## Known architectural gaps

- `APP_ENV` handling is simple and still development-oriented
- Student payments are intentionally read-only; staff/admin own payment creation and status updates
- Full password reset and MFA flows are not implemented
