# Experiment 7: Development of Testing Strategies and Test Cases

## Aim

To design effective testing strategies and develop test cases for validating the Hostel Management System.

## Objectives

- To understand different testing strategies used in software projects
- To design test cases based on the requirements of the Hostel Management System
- To ensure software quality, reliability, and security
- To identify and handle defects in core hostel workflows

## Theory

Testing is a major software engineering activity used to verify that the system behaves according to its requirements. A testing strategy defines how testing will be performed, what levels of testing will be used, which modules will be prioritized, and whether testing will be manual or automated.

For this Hostel Management System, testing must cover role-based authentication, student and room management, room allocation, payment tracking, complaint handling, room-change requests, and audit-sensitive actions. The main testing levels are:

- Unit Testing: verifies individual functions or action-level logic such as validation, role checks, and status updates
- Integration Testing: verifies interaction between pages, actions, sessions, and database tables
- System Testing: verifies full end-to-end business flows in the deployed application
- Acceptance Testing: verifies that student, staff, and admin requirements are satisfied

## Step 1: Requirement Understanding

### Major Functional Requirements

Based on the current implementation and RTM, the main requirements are:

- Staff/admin login authentication
- Student login authentication
- Student record management
- Room record management
- Room allocation and checkout workflow
- Automatic room occupancy and status update
- Payment entry, status tracking, and proof upload
- Student complaint submission and admin complaint resolution
- Student room view
- Student room-change request submission and review
- Audit logging for important actions

### Noun Extraction for Candidate Classes and Subclasses

From the SRS-aligned project requirements, the main nouns are:

- User
- Admin
- Staff
- Student
- Room
- Room Allocation
- Payment
- Complaint
- Room Change Request
- Maintenance Request
- Audit Log
- Session
- Security Helper
- Database
- Report

### Candidate Classes

The following are the candidate classes for the system:

| Candidate Class | Reason |
| --- | --- |
| `User` | Represents admin/staff accounts |
| `Student` | Represents hostel students |
| `Room` | Represents hostel room details and status |
| `RoomAllocation` | Represents assignment of a student to a room |
| `Payment` | Represents monthly payment records |
| `Complaint` | Represents issues raised by students |
| `RoomChangeRequest` | Represents student requests for room changes |
| `MaintenanceRequest` | Represents maintenance issues in schema |
| `AuditLog` | Represents system action history |
| `SessionManager` | Handles authentication and session control |
| `SecurityHelper` | Handles sanitization, CSRF, password, file validation |
| `Database` | Handles query execution and transaction control |

### Candidate Subclasses

- `Admin` and `Staff` are subclasses or role-specializations of `User`
- `StudentUser` can be treated as a specialized authenticated actor of `Student`
- `Complaint` may be specialized by category:
  - `RoomComplaint`
  - `CleanlinessComplaint`
  - `SecurityComplaint`
  - `FoodComplaint`
- `Payment` may be classified by status:
  - `PaidPayment`
  - `PendingPayment`
  - `OverduePayment`

## Step 2: Testing Strategy

### Testing Levels

| Testing Level | Scope in Hostel Management System | Method |
| --- | --- | --- |
| Unit Testing | Input validation, role validation, status update logic, helper methods | Manual + automated where feasible |
| Integration Testing | Page to action flow, session to action flow, action to database flow, transaction behavior | Manual and database-backed tests |
| System Testing | Full workflows such as login, allocation, complaint, payment proof upload | Manual end-to-end |
| Acceptance Testing | Validation against admin/staff/student expectations | Scenario-based manual testing |

### Testing Approach

- Black-box testing for user-facing forms and workflows
- White-box testing for validation branches, role checks, and transaction logic
- Positive testing for valid workflows
- Negative testing for invalid inputs, unauthorized access, and missing records
- Regression testing after schema or action changes

### Modules to Prioritize

- Authentication
- Student management
- Room management
- Room allocation and checkout
- Payment management
- Complaint workflow
- Room-change request workflow

### Manual and Automated Testing Split

| Area | Manual Testing | Automated Testing Suggestion |
| --- | --- | --- |
| Login and navigation | Yes | Add PHP integration checks for login actions |
| Validation rules | Yes | Add unit tests for helper validation methods |
| Room allocation transaction | Yes | Add integration tests with seeded DB data |
| Complaint workflow | Yes | Add form submission tests |
| Payment proof upload | Yes | Add upload validation tests |
| Room-change workflow | Yes | Add status transition tests |

## Step 3: Test Scenarios

The major project scenarios are:

1. Staff/admin logs into the system with valid credentials
2. Staff/admin login is rejected with invalid credentials
3. Admin allocates a room to an eligible student
4. Admin checkout updates allocation and room occupancy correctly
5. Student submits a complaint successfully
6. Admin updates a complaint to resolved status
7. Student uploads payment proof for a valid payment record
8. Student submits a room-change request with an active allocation
9. Staff/admin reviews and updates a room-change request
10. Unauthorized role attempts to access restricted actions

## Step 4: Test Case Design

### Test Case Table

| TC ID | Test Case Name | Level | Precondition | Input | Expected Result |
| --- | --- | --- | --- | --- | --- |
| TC01 | Staff/Admin Login with Valid Credentials | System | Active admin/staff account exists | Valid email and password | Session created and dashboard opened |
| TC02 | Staff/Admin Login with Invalid Password | System | Active admin/staff account exists | Valid email and wrong password | Login rejected with error |
| TC03 | Room Allocation for Eligible Student | Integration | Active admin session, active student, available room | Student ID, room ID, date, rent | Allocation created and room occupancy incremented |
| TC04 | Checkout Active Allocation | Integration | Active admin session, active allocation exists | Allocation ID | Allocation completed and room occupancy decremented |
| TC05 | Student Complaint Submission | System | Active student session | Title, category, description, priority | Complaint stored with `open` status |
| TC06 | Admin Complaint Resolution | Integration | Active admin session, complaint exists | Complaint ID, status, priority, notes | Complaint updated and `resolved_at` set |
| TC07 | Upload Payment Proof | Integration | Active student session, payment belongs to student | Payment ID and valid image file | File uploaded and payment record updated |
| TC08 | Submit Room Change Request | System | Active student session, active allocation exists | Preferred room type, reason | Request stored with `pending` status |
| TC09 | Review Room Change Request | Integration | Active staff/admin session, request exists | Request ID, status, notes | Request updated with reviewer and timestamp |
| TC10 | Unauthorized Complaint Submission by Non-student | Security/System | Admin session active | Complaint form submission | Request denied and redirected |

---

## Detailed Test Cases with Sequence Diagrams

### TC01: Staff/Admin Login with Valid Credentials

**Purpose:** Verify that valid staff/admin credentials create a session and allow access to the dashboard.

**Steps**

1. Open `pages/login.php`
2. Enter valid staff/admin email and password
3. Submit the login form

**Expected Result**

- Credentials are verified against `users`
- Session is created
- User is redirected to `pages/dashboard.php`

```mermaid
sequenceDiagram
    title TC01 - Staff/Admin Login with Valid Credentials
    actor Admin
    participant LoginPage as Login Page
    participant Action as login_process.php
    participant Session as SessionManager
    participant DB as Database

    Admin->>LoginPage: Enter valid email and password
    LoginPage->>Action: Submit POST request
    Action->>DB: Fetch active user by email
    DB-->>Action: User record
    Action->>Action: Verify password
    Action->>Session: createSession(user)
    Action-->>Admin: Redirect to dashboard
```

### TC02: Staff/Admin Login with Invalid Password

**Purpose:** Verify that invalid credentials are rejected.

**Steps**

1. Open `pages/login.php`
2. Enter a valid email and incorrect password
3. Submit the login form

**Expected Result**

- Login fails
- Rate-limit failure is registered
- User remains unauthenticated and receives an error

```mermaid
sequenceDiagram
    title TC02 - Staff/Admin Login with Invalid Password
    actor Admin
    participant LoginPage as Login Page
    participant Action as login_process.php
    participant DB as Database
    participant Security as SecurityHelper

    Admin->>LoginPage: Enter valid email and wrong password
    LoginPage->>Action: Submit POST request
    Action->>DB: Fetch active user by email
    DB-->>Action: User record
    Action->>Action: Verify password
    Action->>Security: registerRateLimitFailure()
    Action-->>Admin: Redirect to login with error
```

### TC03: Room Allocation for Eligible Student

**Purpose:** Verify room allocation for a valid student and available room.

**Steps**

1. Login as admin
2. Open `pages/allocations.php`
3. Submit allocation with valid student, room, date, and rent

**Expected Result**

- Student active status is verified
- Room existence is verified
- Allocation record is inserted
- Room occupancy increases by 1
- Room status becomes `occupied` when capacity is reached

```mermaid
sequenceDiagram
    title TC03 - Room Allocation for Eligible Student
    actor Admin
    participant AllocationPage as Allocations Page
    participant Action as allocate_room.php
    participant DB as Database

    Admin->>AllocationPage: Submit student_id, room_id, date, rent
    AllocationPage->>Action: POST allocation request
    Action->>DB: Validate student exists and active
    DB-->>Action: Student found
    Action->>DB: Validate room exists
    DB-->>Action: Room found
    Action->>DB: Check active allocation for student
    DB-->>Action: No active allocation
    Action->>DB: Begin transaction
    Action->>DB: Insert room_allocation
    Action->>DB: Update room occupancy and status
    Action->>DB: Commit transaction
    Action-->>Admin: Redirect with success
```

### TC04: Checkout Active Allocation

**Purpose:** Verify that checkout completes the allocation and reduces room occupancy.

**Steps**

1. Login as admin
2. Select an active allocation
3. Submit checkout action

**Expected Result**

- Allocation status changes from `active` to `completed`
- Actual checkout date is stored
- Room occupancy decreases by 1
- Room status becomes `available` if capacity is no longer full

```mermaid
sequenceDiagram
    title TC04 - Checkout Active Allocation
    actor Admin
    participant AllocationPage as Allocations Page
    participant Action as checkout_allocation.php
    participant DB as Database

    Admin->>AllocationPage: Submit checkout for allocation
    AllocationPage->>Action: POST allocation_id
    Action->>DB: Fetch allocation
    DB-->>Action: Active allocation
    Action->>DB: Fetch room
    DB-->>Action: Room record
    Action->>DB: Begin transaction
    Action->>DB: Update allocation to completed
    Action->>DB: Decrement room occupancy and update status
    Action->>DB: Commit transaction
    Action-->>Admin: Redirect with success
```

### TC05: Student Complaint Submission

**Purpose:** Verify that a student can submit a valid complaint.

**Steps**

1. Login as student
2. Open `pages/complaints.php`
3. Enter valid title, category, description, and priority
4. Submit the complaint form

**Expected Result**

- Student session and role are verified
- Complaint is inserted with `open` status
- Student room is linked when an active allocation exists
- User is redirected with success message

```mermaid
sequenceDiagram
    title TC05 - Student Complaint Submission
    actor Student
    participant ComplaintPage as Complaints Page
    participant Action as add_complaint.php
    participant Session as SessionManager
    participant DB as Database

    Student->>ComplaintPage: Enter complaint details
    ComplaintPage->>Action: Submit POST request
    Action->>Session: validateSession() and hasRole(student)
    Session-->>Action: Authorized
    Action->>DB: Verify student active
    DB-->>Action: Student found
    Action->>DB: Fetch active allocation room
    DB-->>Action: room_id or null
    Action->>DB: Insert complaint with open status
    Action-->>Student: Redirect with success
```

### TC06: Admin Complaint Resolution

**Purpose:** Verify that admin can update complaint state and resolution details.

**Steps**

1. Login as admin
2. Open complaint management
3. Select complaint and set status to `resolved`
4. Enter priority, assignee, and resolution notes
5. Submit update

**Expected Result**

- Complaint exists check passes
- Assignee is validated if provided
- Complaint status and priority are updated
- `resolved_at` is stored for `resolved` or `closed`

```mermaid
sequenceDiagram
    title TC06 - Admin Complaint Resolution
    actor Admin
    participant ComplaintPage as Complaints Page
    participant Action as update_complaint_status.php
    participant DB as Database

    Admin->>ComplaintPage: Update complaint status to resolved
    ComplaintPage->>Action: Submit POST request
    Action->>DB: Fetch complaint by id
    DB-->>Action: Complaint record
    Action->>DB: Validate assigned_to user
    DB-->>Action: Assignee valid
    Action->>DB: Update complaint fields and resolved_at
    Action->>DB: Insert audit log
    Action-->>Admin: Redirect with success
```

### TC07: Upload Payment Proof

**Purpose:** Verify that a student can upload a valid payment proof image for their own payment record.

**Steps**

1. Login as student
2. Open `pages/payments.php`
3. Choose a valid payment record
4. Upload a JPG, JPEG, or PNG proof image
5. Submit the form

**Expected Result**

- Payment ownership is verified through allocation
- File type and file size are validated
- Image is stored in `uploads/payment-proofs/`
- Payment record is updated with proof path and notes

```mermaid
sequenceDiagram
    title TC07 - Upload Payment Proof
    actor Student
    participant PaymentsPage as Payments Page
    participant Action as upload_payment_proof.php
    participant Security as SecurityHelper
    participant DB as Database
    participant Storage as File Storage

    Student->>PaymentsPage: Select payment and attach image
    PaymentsPage->>Action: Submit multipart POST request
    Action->>DB: Verify payment belongs to student
    DB-->>Action: Payment record
    Action->>Security: validateFileUpload()
    Security-->>Action: File valid
    Action->>Storage: move_uploaded_file()
    Storage-->>Action: File stored
    Action->>DB: Update proof_image_path and notes
    Action-->>Student: Redirect with success
```

### TC08: Submit Room Change Request

**Purpose:** Verify that a student with an active allocation can request a room change.

**Steps**

1. Login as student
2. Open `pages/room-change-requests.php`
3. Enter preferred room type and valid reason
4. Submit request

**Expected Result**

- Student role is verified
- Active allocation is found
- Request is created with `pending` status

```mermaid
sequenceDiagram
    title TC08 - Submit Room Change Request
    actor Student
    participant RequestPage as Room Change Page
    participant Action as add_room_change_request.php
    participant DB as Database

    Student->>RequestPage: Enter room type and reason
    RequestPage->>Action: Submit POST request
    Action->>DB: Fetch active allocation for student
    DB-->>Action: Current room
    Action->>DB: Insert room_change_request with pending status
    Action-->>Student: Redirect with success
```

### TC09: Review Room Change Request

**Purpose:** Verify that staff/admin can review and update room-change requests.

**Steps**

1. Login as staff or admin
2. Open room-change request management page
3. Select a request
4. Update status and add notes
5. Submit

**Expected Result**

- Request existence is verified
- Status is updated
- `reviewed_by` and `reviewed_at` are stored

```mermaid
sequenceDiagram
    title TC09 - Review Room Change Request
    actor StaffAdmin as Staff/Admin
    participant RequestPage as Room Change Page
    participant Action as update_room_change_request.php
    participant DB as Database

    StaffAdmin->>RequestPage: Update request status and notes
    RequestPage->>Action: Submit POST request
    Action->>DB: Fetch request by id
    DB-->>Action: Request exists
    Action->>DB: Update status, notes, reviewer, reviewed_at
    Action-->>StaffAdmin: Redirect with success
```

### TC10: Unauthorized Complaint Submission by Non-student

**Purpose:** Verify that only students can create complaints.

**Steps**

1. Login as admin
2. Attempt to submit complaint action directly

**Expected Result**

- Session is validated
- Role check fails
- Complaint is not created
- User is redirected with error

```mermaid
sequenceDiagram
    title TC10 - Unauthorized Complaint Submission by Non-student
    actor Admin
    participant Action as add_complaint.php
    participant Session as SessionManager

    Admin->>Action: Submit complaint POST directly
    Action->>Session: validateSession()
    Session-->>Action: Session valid
    Action->>Session: hasRole(student)
    Session-->>Action: false
    Action-->>Admin: Redirect with error
```

## Defect Handling Strategy

If a test case fails, the defect should be recorded with the following fields:

- Defect ID
- Test Case ID
- Module Name
- Steps to Reproduce
- Expected Result
- Actual Result
- Severity
- Status
- Assigned Developer

### Suggested Severity Levels

- Critical: login failure, data corruption, transaction inconsistency
- High: broken room allocation, complaint update failure, unauthorized access
- Medium: incorrect validation message, incorrect report output
- Low: UI text issue, minor alignment or display issue

## Acceptance Criteria for the Project

The Hostel Management System can be considered acceptable when:

- Valid users can log in according to role
- Invalid users are blocked
- Admin can manage rooms, students, and allocations correctly
- Students can submit complaints and room-change requests
- Payment records and proof uploads behave correctly
- Role-based access restrictions are enforced
- Room occupancy remains consistent after allocation and checkout

## Result

The testing strategy and test cases for the Hostel Management System were designed successfully. Candidate classes were identified using noun extraction, testing levels were defined, project-specific scenarios were derived, and detailed test cases with sequence diagrams were prepared for validating the core system workflows.
