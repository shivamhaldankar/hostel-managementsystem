# Hostel Management System

Server-rendered PHP/MySQL application for managing hostel operations: students, rooms, allocations, payments, complaints, room-change requests, and authentication.

## Current scope

- Admin and staff accounts stored in `users`
- Student accounts stored in `students`
- Separate staff/admin login and student sign-in pages
- Room inventory and room allocation tracking
- Staff/admin payment history management and student payment history view
- Student payment proof upload for recorded payments
- Complaint register and complaint status workflow
- Student complaint submission and tracking
- Student room details page
- Student room-change request workflow
- Report generation for occupancy, payments, complaints, and audit logs
- Audit logging for core actions
- CSRF protection on state-changing forms
- Login throttling for staff/admin and student sign-in
- Backup and restore scripts for database recovery

## Tech stack

- PHP with MySQLi prepared statements
- MySQL or MariaDB
- Session-based authentication
- Plain CSS and vanilla JavaScript
- XAMPP-friendly local setup

## Entry points

- Student sign-in: `pages/student-login.php`
- Staff/admin login: `pages/login.php`
- Root entry: `index.php` redirects guests to student sign-in and authenticated users to the dashboard

## Authentication model

### Staff/admin

- Table: `users`
- Login with email + password
- Default seeded account:
  - Email: `admin@hostel.com`
  - Password: `Admin@123`
  - First successful login now forces an immediate password change

### Students

- Table: `students`
- Login with email or registration number + password
- Initial password format for new or backfilled accounts:
  - `registration_number@123`

## Database setup

### New installation

Import:

```sql
database/schema.sql
```

### Existing installation upgrade

If your database existed before student authentication was added:

1. Run:

```sql
database/student_auth_migration.sql
```

2. Run the one-time backfill script:

```powershell
d:\XAMPP\php\php.exe database\backfill_student_passwords.php
```

If your database existed before complaints were added, also run:

```sql
database/add_complaints_module.sql
```

If your database existed before room-change requests were added, also run:

```sql
database/room_change_requests_migration.sql
```

If your database existed before performance indexes were added, also run:

```sql
database/performance_indexes.sql
```

If your database existed before payment proof uploads were added, also run:

```sql
database/payment_proof_migration.sql
```

## Local XAMPP setup

1. Place the project in:

```text
d:\XAMPP\htdocs\SOFTWARE\hostel-management-system
```

2. Start `Apache` and `MySQL` from the XAMPP Control Panel.

3. Verify database settings in `config/config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'hostel_management');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_PORT', 3306);
```

4. Open:

```text
http://localhost/SOFTWARE/hostel-management-system/
```

## Main modules

- `pages/dashboard.php`: role-aware dashboard
- `pages/students.php`: student management
- `pages/rooms.php`: room management
- `pages/allocations.php`: room allocations
- `pages/payments.php`: staff/admin payment history management and student payment history view
- `pages/complaints.php`: student complaint submission/history and staff/admin complaint workflow
- `pages/my-room.php`: student room details page
- `pages/room-change-requests.php`: student room-change requests and staff/admin review
- `pages/profile.php`: basic profile page
- `pages/reports.php`: report generation and audit log review for staff/admin users

## Project structure

```text
hostel-management-system/
|-- actions/
|-- config/
|-- css/
|-- database/
|-- includes/
|-- js/
|-- logs/
|-- pages/
|-- ARCHITECTURE.md
|-- DATABASE_ARCHITECTURE.md
|-- DEPLOYMENT.md
|-- DIAGRAMS.md
|-- FILE_LISTING.md
|-- PROJECT_SUMMARY.md
|-- QUICKSTART.md
`-- README.md
```

## Important limitations

- `maintenance_requests` exists in the schema, but no UI currently manages it.
- `config/config.php` uses `display_errors = 1` and `APP_ENV = 'development'` by default.
- Student payments are view-only; students can upload proof for existing payment records, but staff/admin create payment entries and change payment status.
- Real UPI processing still depends on configuring a real hostel UPI ID in `config/config.php`.
- Report export currently supports CSV output.

## Recommended next work

1. Implement password reset flows.
2. Extend the same CSRF enforcement to any new state-changing forms added later.
3. Add room-change request fulfillment workflow tied to allocation changes.
4. Harden production configuration and hide detailed errors.

## Recovery

Backup and restore guidance is available in:

```text
RECOVERY.md
```
