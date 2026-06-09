# Requirement Traceability Matrix Review

This review validates the RTM against the current checked-in implementation, schema, and project documentation.

Note: `database/er-diagram.puml` and `database/er-diagram-chen.puml` were referenced in the IDE context but are not present in the repository snapshot used for this review. Coverage below is therefore based on the actual PHP code, SQL schema, and markdown design documents in the repo.

## Corrected RTM

| Req ID | SRS Requirement | Type | Design / Implementation Reference | Correct Status | Notes |
| --- | --- | --- | --- | --- | --- |
| R1 | Admin login authentication | Functional | `pages/login.php`, `actions/login_process.php`, `config/SessionManager.php` | Covered | Staff/admin authentication is implemented with password verification and session creation. |
| R2 | Manage student records (Add/Update/View) | Functional | `pages/students.php`, `actions/add_student.php`, `actions/update_student.php` | Covered | Admin management UI and actions exist. |
| R3 | Room allocation to students | Functional | `pages/allocations.php`, `actions/allocate_room.php`, `database/schema.sql` | Covered | Allocation workflow and allocation table exist. |
| R4 | Automatic room status update | Functional | `actions/allocate_room.php`, `actions/checkout_allocation.php` | Covered | Room occupancy and room status are updated automatically during allocation and checkout. |
| R5 | Manage complaints (Admin) | Functional | `pages/complaints.php`, `actions/update_complaint_status.php` | Covered | Admin complaint register and status workflow are implemented. |
| R6 | Student views personal details | Functional | `pages/profile.php`, `pages/dashboard.php` | Covered | Student-facing profile and dashboard details exist. |
| R7 | Display room details to students | Functional | `pages/my-room.php`, `database/schema.sql` | Covered | Students can view their current room and allocation details. |
| R8 | View fee status | Functional | `pages/payments.php`, `database/schema.sql` | Covered | Students can view payment history and status. |
| R9 | Register complaints (Student) | Functional | `pages/complaints.php`, `actions/add_complaint.php` | Covered | Student complaint submission is implemented. |
| R10 | Store data in database | Functional | `database/schema.sql`, `config/Database.php` | Covered | Persistent storage exists across modules. |
| R11 | Data integrity (PK/FK) | Functional | `database/schema.sql` | Covered | Primary keys, foreign keys, and unique constraints are defined. |
| R12 | Fast data retrieval | Non-Functional | `database/schema.sql`, `database/performance_indexes.sql`, reports queries | Covered | Reporting and lookup paths now have supporting indexes and index-friendly filters. |
| R13 | System performance | Non-Functional | `ARCHITECTURE.md`, indexed queries, limited report views | Covered | The current implementation adds concrete query and reporting optimizations in addition to the existing architecture. |
| R14 | Multi-user support | Non-Functional | Session-based PHP/MySQL architecture, transactional updates | Covered | The application supports concurrent authenticated users with isolated sessions and transactional occupancy updates. |
| R15 | Role-based access control | Non-Functional | `config/SessionManager.php`, protected pages/actions | Covered | Exact role checks and explicit multi-role checks now separate admin-only and staff/admin areas. |
| R16 | Protect admin credentials | Non-Functional | `actions/login_process.php`, `actions/update_password.php`, `config/SecurityHelper.php` | Covered | Password hashing, throttling, and forced default-password change for the seeded admin account are implemented. |
| R17 | User-friendly interface | Non-Functional | `includes/header.php`, `css/style.css`, page UIs | Covered | The app has a consistent role-aware UI and page structure. |
| R18 | Easy navigation | Non-Functional | `includes/header.php`, `pages/dashboard.php` | Covered | Navigation menu and dashboard quick links are implemented. |
| R19 | Data consistency | Non-Functional | `database/schema.sql`, transactional actions | Covered | Constraints and transactional updates support consistency. |
| R20 | Failure recovery | Non-Functional | `RECOVERY.md`, `database/backup_database.ps1`, `database/restore_database.ps1` | Covered | Backup, restore, and verification steps are now defined and scripted. |

## Key Corrections Compared To The Original RTM

- `R4` should be `Covered`, not `Partially Covered`.
- `R6` should be `Covered`, not `Missing`.
- `R15` is now `Covered` after the explicit role-separation update.
- `R18` should be `Covered`, not `Partially Covered`.
- `R20` is now `Covered` after adding backup and restore assets.

## Evidence Highlights

- Role enforcement exists in `config/SessionManager.php` and protected pages/actions such as `pages/students.php`, `actions/add_payment_record.php`, and `actions/update_complaint_status.php`.
- Automatic room status updates exist in `actions/allocate_room.php` and `actions/checkout_allocation.php`.
- Student self-service exists through `pages/profile.php`, `pages/my-room.php`, `pages/payments.php`, and `pages/complaints.php`.
- Database integrity and retrieval support are visible in `database/schema.sql` and `database/performance_indexes.sql` through foreign keys, unique constraints, and indexes.

## Documentation Drift

This review reflects the current repository state after the security, performance, and recovery updates.
