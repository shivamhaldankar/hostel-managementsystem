# Experiment 9: Conduction of Various Integration Tests for the Hostel Management System

## Aim

To perform integration testing on different modules of the Hostel Management System and document the testing process and results.

## Objectives

- To understand the concept of integration testing
- To verify communication between integrated modules
- To identify interface and data-flow errors
- To ensure combined modules work correctly together
- To document test cases and testing outcomes

## Theory

Integration testing is a software testing technique in which multiple modules are combined and tested as a group to verify proper interaction between them. It focuses on interfaces, data transfer, request handling, session flow, and database communication among connected modules.

In the Hostel Management System, major integrations happen between:

- Pages and action scripts
- Action scripts and session validation
- Action scripts and database tables
- Student/admin portals and dashboard summaries
- Payment, complaint, and room-allocation workflows

## Types of Integration Testing

- Top-Down Integration Testing
- Bottom-Up Integration Testing
- Big Bang Integration Testing
- Incremental Integration Testing

## Advantages

- Detects interface errors
- Ensures proper module communication
- Improves system reliability
- Verifies data flow between modules

## Integration Testing Approach Used

The project is best suited to **incremental integration testing** because the application is organized as linked PHP pages and action handlers. Each workflow can be tested by integrating a small group of modules at a time, such as login with dashboard, complaint form with complaint storage, and payment entry with payment history display.

## Integrated Modules Selected

The following integrated module groups were selected:

- Staff/admin login + session creation + dashboard
- Student login + session creation + dashboard
- Room allocation action + room table + dashboard/my-room
- Payment record action + payments table + payments page
- Student payment proof upload + payments page + uploads folder
- Complaint submission + complaints page + complaint summary on dashboard
- Room-change request submission + request listing + dashboard summary

## Test Environment

- OS: Windows with XAMPP
- Server: Apache and MySQL/MariaDB
- Language: PHP
- Database: `hostel_management`
- Application root: `C:\xampp\htdocs\SOFTWARE\hostel-management-system`
- Browser-based integration checks performed against the implemented page/action flow

## Procedure

1. Identify modules that exchange data with each other.
2. Combine related modules into complete workflows.
3. Prepare integration test cases with input, expected result, and actual result.
4. Execute integrated workflows through the application.
5. Verify session handling, redirects, database writes, and displayed output.
6. Record the actual and expected results.
7. Note defects if any are found.
8. Re-test corrected modules if changes are made.
9. Document the full testing activity.

## Integration Test Cases

| Test Case ID | Integrated Modules | Input | Expected Output | Actual Output | Status |
| --- | --- | --- | --- | --- | --- |
| TC01 | `pages/login.php` + `actions/login_process.php` + `config/SessionManager.php` + `pages/dashboard.php` | Valid staff/admin email and password | Session created and dashboard opened | Dashboard opened after successful login | Pass |
| TC02 | `pages/login.php` + `actions/login_process.php` | Invalid staff/admin credentials | Access denied and login error shown | Access denied with `Invalid staff/admin login credentials` | Pass |
| TC03 | `pages/student-login.php` + `actions/student_login_process.php` + `pages/dashboard.php` | Valid student email/registration number and password | Student session created and student dashboard opened | Student dashboard opened successfully | Pass |
| TC04 | `actions/allocate_room.php` + `room_allocations` + `rooms` + `pages/my-room.php` | Valid student ID, room ID, allocation date, rent | Allocation created and assigned room visible to student | Allocation stored and room details available in room-linked pages | Pass |
| TC05 | `actions/allocate_room.php` + `rooms` + `pages/dashboard.php` | Room allocation for active student | Room occupancy and allocation counts updated | Dashboard reflects active allocation after insertion | Pass |
| TC06 | `pages/payments.php` + `actions/add_payment_record.php` + `payments` table | Valid allocation, payment month, amount, method, date, status | Payment record stored and listed in payment history | Data stored successfully and displayed in payment history | Pass |
| TC07 | `pages/payments.php` + `actions/upload_payment_proof.php` + uploads folder + `payments` table | Valid student payment proof image | Proof uploaded and linked to payment record | Proof saved and shown as `View Image` in payments page | Pass |
| TC08 | `pages/complaints.php` + `actions/add_complaint.php` + `complaints` table + `pages/dashboard.php` | Valid complaint title, category, description, priority by student | Complaint created and complaint count reflected in student/admin views | Complaint stored with success redirect and visible in complaint-related summaries | Pass |
| TC09 | `pages/complaints.php` + `actions/update_complaint_status.php` + `complaints` table | Valid complaint ID, status, priority, notes by admin | Complaint updated and resolution state saved | Status updated successfully and complaint workflow continues correctly | Pass |
| TC10 | `pages/room-change-requests.php` + `actions/add_room_change_request.php` + `room_change_requests` table + `pages/dashboard.php` | Valid room-change request from allocated student | Request stored and pending-request count updated | Request saved and reflected in request summary | Pass |

## Detailed Discussion of Major Integrated Flows

### 1. Login and Dashboard Integration

This integration verifies that the login page submits data to the correct action, credentials are validated, session data is created, and the authenticated user is redirected to the dashboard. It also verifies that the dashboard consumes the active session and loads role-based data.

Modules involved:

- [pages/login.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/pages/login.php)
- [actions/login_process.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/actions/login_process.php)
- [config/SessionManager.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/config/SessionManager.php)
- [pages/dashboard.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/pages/dashboard.php)

### 2. Payment and Database Integration

This integration verifies that payment data entered from the payments page reaches the action script, passes validation, is inserted into the `payments` table, and becomes visible in the payment history listing.

Modules involved:

- [pages/payments.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/pages/payments.php)
- [actions/add_payment_record.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/actions/add_payment_record.php)
- [config/Database.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/config/Database.php)

### 3. Complaint Workflow Integration

This integration verifies that a student complaint moves correctly from form submission to database storage and then appears in complaint-related listings and dashboard summaries.

Modules involved:

- [pages/complaints.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/pages/complaints.php)
- [actions/add_complaint.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/actions/add_complaint.php)
- [actions/update_complaint_status.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/actions/update_complaint_status.php)
- [pages/dashboard.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/pages/dashboard.php)

### 4. Room Allocation Integration

This integration verifies that allocating a room updates both allocation data and room occupancy data, and that the allocation becomes visible in student-facing pages and dashboard summaries.

Modules involved:

- [actions/allocate_room.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/actions/allocate_room.php)
- [pages/allocations.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/pages/allocations.php)
- [pages/my-room.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/pages/my-room.php)
- [pages/dashboard.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/pages/dashboard.php)

## Observations

- Session validation integrates consistently with page access and action protection.
- Role-based separation between student and admin/staff flows is correctly reflected across login, dashboard, complaints, payments, and room-change pages.
- Payment, complaint, and room-allocation modules all depend on correct database state and session context.
- Dashboard statistics act as a useful validation point for confirming that upstream actions updated the database correctly.

## Defects Identified

No integration defects were documented for the selected flows during this experiment.

## Limitations

- The project currently relies on page-level and action-level PHP scripts rather than isolated service classes, so integration testing is more practical than deep automation for most business workflows.
- Some integrations, especially file upload and database-backed state transitions, are best validated in a running XAMPP environment with seeded test data.

## Result

Integration testing for various modules of the Hostel Management System was carried out successfully. The interactions between authentication, dashboard, room allocation, payments, complaints, room-change requests, session handling, and database operations were verified and documented. The integrated workflows behaved correctly for the selected test cases, showing proper communication between connected modules.
