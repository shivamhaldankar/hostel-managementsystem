# Diagram Content Guide

This file lists what should be included in each major diagram for the Hostel Management System.

## 1. ER Diagram

Include these entities:

- `USERS`
- `STUDENTS`
- `ROOMS`
- `ROOM_ALLOCATIONS`
- `PAYMENTS`
- `COMPLAINTS`
- `ROOM_CHANGE_REQUESTS`
- `MAINTENANCE_REQUESTS`
- `AUDIT_LOGS`

Include these key relationships:

- `USERS -> AUDIT_LOGS`
- `USERS -> COMPLAINTS.requested_by`
- `USERS -> COMPLAINTS.assigned_to`
- `STUDENTS -> COMPLAINTS.student_id`
- `STUDENTS -> COMPLAINTS.requested_by_student_id`
- `ROOMS -> COMPLAINTS.room_id`
- `STUDENTS -> ROOM_ALLOCATIONS.student_id`
- `ROOMS -> ROOM_ALLOCATIONS.room_id`
- `ROOM_ALLOCATIONS -> PAYMENTS.allocation_id`
- `STUDENTS -> ROOM_CHANGE_REQUESTS.student_id`
- `ROOMS -> ROOM_CHANGE_REQUESTS.current_room_id`
- `USERS -> ROOM_CHANGE_REQUESTS.reviewed_by`
- `ROOMS -> MAINTENANCE_REQUESTS.room_id`
- `USERS -> MAINTENANCE_REQUESTS.requested_by`
- `USERS -> MAINTENANCE_REQUESTS.assigned_to`

Include important attributes:

- Primary keys
- Foreign keys
- Status fields
- Date/timestamp fields
- Student payment proof field: `proof_image_path`

## 2. Use Case Diagram

Actors:

- `Admin/Staff`
- `Student`

Common use cases:

- `Login`
- `Logout`
- `View Dashboard`
- `View Profile`

Admin/Staff use cases:

- `Manage Students`
- `Manage Rooms`
- `Manage Allocations`
- `View Payment History`
- `Add Payment History`
- `Update Payment Status`
- `Manage Complaints`
- `Review Room Change Requests`

Student use cases:

- `View My Room`
- `View My Payments`
- `Upload Payment Proof`
- `Submit Complaint`
- `View Complaint History`
- `Submit Room Change Request`
- `View Room Change History`

## 3. Sequence Diagram

Recommended flows to show:

- `Login flow`
- `Student complaint submission`
- `Student payment proof upload`
- `Student room change request submission`
- `Admin/Staff payment history update`
- `Admin/Staff room change request review`

Typical participants:

- `User`
- `Browser/Page`
- `PHP Action`
- `config/config.php`
- `SessionManager`
- `Database`

Typical sequence structure:

1. Open page
2. Load config
3. Validate session
4. Query database
5. Submit form
6. Action validates input
7. Database insert or update
8. Redirect with success or error

## 4. Class Diagram

Core classes:

- `Database`
- `SessionManager`
- `SecurityHelper`

Core data classes or conceptual entities:

- `User`
- `Student`
- `Room`
- `RoomAllocation`
- `Payment`
- `Complaint`
- `RoomChangeRequest`
- `MaintenanceRequest`
- `AuditLog`

Show these relationships:

- `SessionManager --> Database`
- `SecurityHelper ..> Database`
- `Student -> RoomAllocation`
- `Room -> RoomAllocation`
- `RoomAllocation -> Payment`
- `Student -> Complaint`
- `Room -> Complaint`
- `User -> Complaint`
- `Student -> RoomChangeRequest`
- `Room -> RoomChangeRequest`
- `User -> RoomChangeRequest`
- `User -> AuditLog`

## 5. Activity Diagram

Recommended processes:

- Student login
- Student complaint submission
- Student payment proof upload
- Student room change request
- Admin/Staff payment status update

Each activity diagram should include:

- Start
- Validation step
- Decision points
- Database action
- Success/error result
- End

## 6. State Diagram

Recommended entities with states:

### Complaint

- `open`
- `in_progress`
- `resolved`
- `closed`

### Payment

- `pending`
- `paid`
- `overdue`
- `cancelled`

### Room change request

- `pending`
- `approved`
- `rejected`
- `completed`

## 7. DFD

External entities:

- `Admin/Staff`
- `Student`

Processes:

- Authentication
- Room allocation management
- Payment management
- Complaint handling
- Room change request handling
- Profile and room details viewing

Data stores:

- `users`
- `students`
- `rooms`
- `room_allocations`
- `payments`
- `complaints`
- `room_change_requests`
- `maintenance_requests`
- `audit_logs`

## 8. Recommended Diagram Order For Reports

If you are preparing a report or presentation, use this order:

1. Use Case Diagram
2. ER Diagram
3. Class Diagram
4. Sequence Diagram
5. Activity Diagram
6. State Diagram
7. DFD

## 9. Notes

- Treat `Admin` and `Staff` as one operational actor: `Admin/Staff`
- Student payments are view-only
- Students can upload payment proof for existing payment records
- Students can submit complaints
- Students can view room details
- Students can submit room change requests

## 10. Recommended Diagram Colors

Use a clean blue-slate palette that matches the application UI.

Core palette:

- `Primary / Admin`: `#2C3E50`
- `Secondary / Student`: `#3498DB`
- `Accent / Shared actions`: `#5DADE2`
- `Success`: `#27AE60`
- `Warning`: `#F39C12`
- `Danger`: `#E74C3C`
- `Canvas`: `#F7FAFC`
- `Card / Node fill`: `#FFFFFF`
- `Border`: `#BFC9D3`
- `Text`: `#1F2D3D`

Suggested usage:

- Actors: strong fill with white text
- System boundary: very light blue or gray fill with slate border
- Shared use cases: light blue fill
- Admin/Staff use cases: light slate fill
- Student use cases: light cyan-blue fill
- Approved or success states: green
- Pending or review states: amber
- Rejected, failed, or cancelled states: red

Recommended fills by diagram type:

- Use Case Diagram
  - `Admin/Staff`: fill `#2C3E50`, text `#FFFFFF`
  - `Student`: fill `#3498DB`, text `#FFFFFF`
  - Common use cases: fill `#EBF5FB`, border `#5DADE2`
  - Admin/Staff use cases: fill `#EAF0F6`, border `#2C3E50`
  - Student use cases: fill `#E8F6FD`, border `#3498DB`
- ER Diagram
  - Entity headers: `#2C3E50`
  - Entity body: `#FDFEFE`
  - Relationship lines: `#7F8C8D`
  - Primary key emphasis: `#27AE60`
  - Foreign key emphasis: `#F39C12`
- Sequence Diagram
  - Actor headers: `#2C3E50`
  - Lifelines: `#AAB7C4`
  - Request arrows: `#3498DB`
  - Database participant: `#EAF2F8`
  - Alternate blocks: `#FCF3CF`
- State Diagram
  - `open` or `pending`: `#F39C12`
  - `in_progress`: `#3498DB`
  - `resolved`, `approved`, or `paid`: `#27AE60`
  - `closed`, `rejected`, `cancelled`, or `overdue`: `#E74C3C`
