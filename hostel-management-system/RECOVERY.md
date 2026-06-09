# Backup And Recovery

This project now includes a basic recovery workflow for the MySQL database.

## Included scripts

- `database/backup_database.ps1`
- `database/restore_database.ps1`

These scripts target a standard XAMPP installation on Windows and can be adjusted with parameters.

## Create a backup

```powershell
powershell -ExecutionPolicy Bypass -File database\backup_database.ps1 -Password ""
```

Optional parameters:

- `-MySqlDumpPath`
- `-Host`
- `-Port`
- `-Database`
- `-User`
- `-Password`
- `-OutputDir`

## Restore from backup

```powershell
powershell -ExecutionPolicy Bypass -File database\restore_database.ps1 -BackupFile .\backups\hostel_management-YYYYMMDD-HHMMSS.sql -Password ""
```

## Recovery procedure

1. Stop application writes by signing out admins/staff and pausing Apache access if required.
2. Create a fresh backup of the current database state before any restore attempt.
3. Restore the chosen SQL backup using `database\restore_database.ps1`.
4. Re-run any required upgrade scripts for older databases:
   - `database\student_auth_migration.sql`
   - `database\add_complaints_module.sql`
   - `database\room_change_requests_migration.sql`
   - `database\performance_indexes.sql`
5. Verify core modules after restore:
   - staff/admin login
   - student login
   - dashboard
   - rooms and allocations
   - complaints
   - payments
   - reports export
6. Review `logs/error.log` and confirm recent records are accessible.

## Recommended backup policy

- Take a scheduled daily full backup.
- Keep at least 7 daily copies and 4 weekly copies.
- Test restore on a non-production environment at regular intervals.
- Store at least one backup copy outside the application directory.
