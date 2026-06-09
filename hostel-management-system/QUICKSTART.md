# Quick Start

## 1. Put the project in XAMPP

```text
d:\XAMPP\htdocs\SOFTWARE\hostel-management-system
```

## 2. Start services

Start these in the XAMPP Control Panel:

- Apache
- MySQL

If MySQL is not running, login will fail before any page logic works.

## 3. Import the database

For a new database, import:

```sql
database/schema.sql
```

For an older database that already existed before student login support:

```sql
database/student_auth_migration.sql
```

Then run:

```powershell
d:\XAMPP\php\php.exe database\backfill_student_passwords.php
```

If your older database is also missing complaints:

```sql
database/add_complaints_module.sql
```

If your older database is missing payment proof support:

```sql
database/payment_proof_migration.sql
```

If your older database is missing room change requests:

```sql
database/room_change_requests_migration.sql
```

## 4. Verify database config

Check `config/config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'hostel_management');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_PORT', 3306);
```

## 5. Open the app

```text
http://localhost/SOFTWARE/hostel-management-system/
```

## Login URLs

- Student: `http://localhost/SOFTWARE/hostel-management-system/pages/student-login.php`
- Staff/admin: `http://localhost/SOFTWARE/hostel-management-system/pages/login.php`

## Default credentials

### Admin

- Email: `admin@hostel.com`
- Password: `Admin@123`
- First login forces a password change before normal navigation resumes

### Students

- Username: student email or registration number
- Initial password: `registration_number@123`

## First checks after setup

1. Log in as admin.
2. Add a student.
3. Add a room.
4. Allocate the student to a room.
5. Test student sign-in.
6. Open student `My Room`, `Complaints`, `Payments`, and `Room Change` pages.

## Common problems

- `A database error occurred`: MySQL is not running, wrong credentials, or wrong port.
- `Duplicate entry 'admin@hostel.com'`: default admin already exists.
- Student login fails on an older database: you did not run `student_auth_migration.sql` and the backfill script.
- Payment proof upload fails on an older database: you did not run `payment_proof_migration.sql`.
- Room change page fails on an older database: you did not run `room_change_requests_migration.sql`.
