# Database Architecture

## Database name

`hostel_management`

## Main tables

### `users`

Staff and admin accounts.

Important columns:

- `user_id`
- `email`
- `password_hash`
- `full_name`
- `role`
- `is_active`

### `students`

Student records and student authentication.

Important columns:

- `student_id`
- `registration_number`
- `first_name`
- `last_name`
- `email`
- `password_hash`
- `course`
- `academic_year`
- `is_active`

### `rooms`

Room inventory and occupancy information.

### `room_allocations`

Maps active and historical room assignments between students and rooms.

### `payments`

Tracks payment records against a room allocation.

Important columns:

- `allocation_id`
- `payment_date`
- `amount_paid`
- `payment_month`
- `payment_status`
- `payment_method`
- `receipt_number`
- `proof_image_path`

### `room_change_requests`

Tracks student requests to move from their current room to another room type.

Important columns:

- `request_id`
- `student_id`
- `current_room_id`
- `preferred_room_type`
- `reason`
- `status`
- `admin_notes`
- `reviewed_by`
- `reviewed_at`

### `maintenance_requests`

Defined in schema but not yet surfaced in the UI.

### `complaints`

Tracks complaint records, priority, assignment, and resolution state.

### `audit_logs`

Stores action history and metadata.

## Relationship summary

- `room_allocations.room_id -> rooms.room_id`
- `room_allocations.student_id -> students.student_id`
- `payments.allocation_id -> room_allocations.allocation_id`
- `maintenance_requests.room_id -> rooms.room_id`
- `maintenance_requests.requested_by -> users.user_id`
- `complaints.student_id -> students.student_id`
- `complaints.room_id -> rooms.room_id`
- `complaints.requested_by -> users.user_id`
- `complaints.requested_by_student_id -> students.student_id`
- `complaints.assigned_to -> users.user_id`
- `room_change_requests.student_id -> students.student_id`
- `room_change_requests.current_room_id -> rooms.room_id`
- `room_change_requests.reviewed_by -> users.user_id`
- `audit_logs.user_id -> users.user_id`

## Notes on student authentication

Student authentication requires `students.password_hash`.

For existing databases created before this column existed:

1. Run `database/student_auth_migration.sql`
2. Run `database/backfill_student_passwords.php`

## Seed data

`schema.sql` inserts a default admin account into `users`.

## Important caveats

- `maintenance_requests` exists in the schema, but there is still no full UI for it.
- Student payment proof upload works against existing payment rows; students do not create payment rows directly.
