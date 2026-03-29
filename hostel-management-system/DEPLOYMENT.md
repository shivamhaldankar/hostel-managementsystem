# Deployment Notes

## Local deployment with XAMPP

### Required services

- Apache
- MySQL

If MySQL is not listening on `localhost:3306`, the application will fail before authentication or page queries can run.

## Deployment steps

1. Copy the project to:

```text
d:\XAMPP\htdocs\SOFTWARE\hostel-management-system
```

2. Start Apache and MySQL.

3. Import `database/schema.sql`.

4. If upgrading an existing database:

- Run `database/student_auth_migration.sql`
- Run `database/backfill_student_passwords.php`
- Run `database/add_complaints_module.sql` if complaints are missing
- Run `database/payment_proof_migration.sql` if `payments.proof_image_path` is missing
- Run `database/room_change_requests_migration.sql` if room change requests are missing

5. Verify `config/config.php`.

## PHP command examples

```powershell
d:\XAMPP\php\php.exe -l pages\student-login.php
d:\XAMPP\php\php.exe database\backfill_student_passwords.php
```

## Production hardening checklist

- Set `APP_ENV` away from development behavior
- Disable `display_errors`
- Use a real database password
- Use HTTPS
- Set `session.cookie_secure = 1`
- Review session IP locking if users are behind changing proxies
- Change the default admin password
- Restrict direct file access as needed with web server config

## Runtime paths

- Logs: `logs/error.log`
- Main config: `config/config.php`
- Schema: `database/schema.sql`

## Troubleshooting

### Login shows database error

Check:

- MySQL service is running
- `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, `DB_NAME` are correct
- The database exists

### Student login fails on old data

Check:

- `students.password_hash` exists
- Backfill script has been run
- The student record is active

### Complaint pages fail

Check:

- The `complaints` table exists
- Complaint migration has been imported for older installs

### Payment proof upload fails

Check:

- The `payments.proof_image_path` column exists
- The `uploads/` folder is writable by PHP
- The uploaded file is a JPG or PNG image

### Room change requests fail

Check:

- The `room_change_requests` table exists
- The migration has been imported for older installs
