# File Listing

## Root files

- `index.php`: guest redirect and authenticated entry point
- `README.md`: primary project overview
- `QUICKSTART.md`: short setup guide
- `PROJECT_SUMMARY.md`: current scope summary
- `ARCHITECTURE.md`: application design notes
- `DATABASE_ARCHITECTURE.md`: schema overview
- `DEPLOYMENT.md`: deployment and troubleshooting notes
- `DIAGRAMS.md`: simple text diagrams
- `test_login.php`: local login/debug helper
- `test_password.php`: password/hash helper
- `update_password.sql`: example password update statement

## `config/`

- `config.php`: constants, session bootstrapping, class loading, database initialization
- `Database.php`: MySQLi wrapper and error handling
- `SessionManager.php`: session creation, validation, and role helpers
- `SecurityHelper.php`: hashing, sanitization, validation, audit helper

## `database/`

- `schema.sql`: base schema for new installs
- `student_auth_migration.sql`: adds `students.password_hash` to older databases
- `backfill_student_passwords.php`: one-time hash backfill for existing students
- `add_complaints_module.sql`: complaint schema migration for older installs
- `payment_proof_migration.sql`: adds `payments.proof_image_path` to older databases
- `room_change_requests_migration.sql`: adds room change request workflow tables for older databases

## `pages/`

- `student-login.php`: dedicated student sign-in page
- `login.php`: staff/admin login page
- `dashboard.php`: role-aware dashboard
- `students.php`: student management UI
- `rooms.php`: room management UI
- `allocations.php`: room allocation UI
- `payments.php`: staff/admin payment history UI and student payment history/proof upload view
- `complaints.php`: student complaint flow and staff/admin complaint register
- `my-room.php`: student room details page
- `room-change-requests.php`: student room-change requests and staff/admin review page
- `profile.php`: profile details page
- `logout.php`: logout endpoint

## `actions/`

- `login_process.php`: shared login handler for staff/admin and students
- `add_student.php`: creates student records and initial password hashes
- `delete_student.php`: deactivates students
- `add_room.php`: creates rooms
- `allocate_room.php`: allocates rooms to students
- `add_complaint.php`: creates complaints
- `update_complaint_status.php`: updates complaint workflow fields
- `add_payment_record.php`: staff/admin create payment history entries
- `update_payment_status.php`: staff/admin update payment status
- `upload_payment_proof.php`: student proof upload for existing payment entries
- `add_room_change_request.php`: student room-change request submission
- `update_room_change_request.php`: staff/admin room-change request review

## `includes/`

- `header.php`: top navigation and auth gate
- `footer.php`: shared footer

## Frontend assets

- `css/style.css`: application styling
- `js/main.js`: client-side behavior

## Runtime folders

- `logs/`: application log output

## Current documentation note

These docs describe the current repository state, including student complaints, student room details, room change requests, student payment proof uploads, and staff/admin payment management.
