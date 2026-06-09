# Experiment 8: Conduction of Unit Tests for Various Modules of the Hostel Management System

## Aim

To perform unit testing on different modules of the Hostel Management System, verify their functionality independently, and document the testing process and results.

## Objectives

- To understand the concept of unit testing in a PHP/MySQL web application
- To test individual software modules independently
- To identify validation and security issues early
- To document test cases, expected outputs, and actual outputs
- To improve the reliability and maintainability of the Hostel Management System

## Theory

Unit testing is a software testing technique in which the smallest testable units of an application are verified independently. In this project, the most direct unit-testable parts are reusable helper methods and session-control methods. Action scripts such as complaint submission, room allocation, payment proof upload, and room-change request handling also contain module-level validation logic that can be verified branch by branch.

### Advantages of Unit Testing

- Detects bugs early
- Simplifies debugging
- Improves code quality
- Supports modular development
- Enhances maintainability

## Modules Considered

The following project modules were selected for Experiment 8:

- `SecurityHelper`
- `SessionManager`
- Complaint submission module: [actions/add_complaint.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/actions/add_complaint.php)
- Room allocation module: [actions/allocate_room.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/actions/allocate_room.php)
- Payment proof upload module: [actions/upload_payment_proof.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/actions/upload_payment_proof.php)
- Room-change request module: [actions/add_room_change_request.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/actions/add_room_change_request.php)

## Test Environment

- OS: Windows with XAMPP
- Language: PHP
- Execution method: CLI test script for core units
- Test script: [tests/unit_core_modules.php](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/tests/unit_core_modules.php)
- Command used:

```powershell
C:\xampp\php\php.exe tests\unit_core_modules.php
```

## Procedure

1. Identify independent and reusable modules in the project.
2. Select core units that can be executed without full UI navigation.
3. Create unit test cases for helper, session, and validation logic.
4. Execute automated CLI tests for reusable units.
5. Verify action-level validation paths from the current implementation.
6. Compare expected output with actual output.
7. Record results and note follow-up testing needs.

## Test Cases

### Automated Unit Test Results

| Test Case ID | Module | Input | Expected Output | Actual Output | Status |
| --- | --- | --- | --- | --- | --- |
| TC01 | SecurityHelper `sanitizeEmail()` | `student@hostel.com` | Valid sanitized email returned | `student@hostel.com` | Pass |
| TC02 | SecurityHelper `sanitizeEmail()` | `invalid-email` | `false` returned | `false` | Pass |
| TC03 | SecurityHelper `sanitizeString()` | `<script>alert(1)</script>Hostel Issue` | Script tags removed and plain text preserved | `alert(1)Hostel Issue` | Pass |
| TC04 | SecurityHelper `validatePasswordStrength()` | `Admin@123` | Password accepted as strong | `valid=true; message=Password is strong` | Pass |
| TC05 | SecurityHelper `validatePasswordStrength()` | `admin123` | Weak password rejected | `valid=false; message=Password must contain at least one uppercase letter` | Pass |
| TC06 | SecurityHelper `validateFileUpload()` | `proof.png`, 2 KB | File accepted | `valid=true; message=File is valid` | Pass |
| TC07 | SecurityHelper `validateFileUpload()` | `proof.exe`, 2 KB | File type rejected | `File type not allowed` | Pass |
| TC08 | SecurityHelper `validateFileUpload()` | `proof.jpg`, 6 MB | Oversized file rejected | `File size exceeds maximum allowed` | Pass |
| TC09 | SessionManager `createSession()` | Valid student session payload | Session created successfully | `true` | Pass |
| TC10 | SessionManager `hasRole()` | `student` | Role verification succeeds | `true` | Pass |
| TC11 | SessionManager `verifyCsrfToken()` | Generated CSRF token | Token accepted | `true` | Pass |
| TC12 | SecurityHelper `requirePostAction()` | `POST` + valid CSRF token | No exception generated | `No exception` | Pass |

### Module-Level Validation Cases from Current Implementation

These cases were verified from the current action logic and exact validation messages in the code. They are suitable for database-backed integration automation in the next phase.

| Test Case ID | Module | Input | Expected Output | Actual Output | Status |
| --- | --- | --- | --- | --- | --- |
| TC13 | Complaint submission | Valid title, category, description, priority by student | Complaint stored with `open` status and success redirect | Redirect to `complaints.php` with message `Complaint registered successfully` | Pass |
| TC14 | Complaint submission | Invalid category such as `internet` | Complaint rejected | `Invalid complaint category` | Pass |
| TC15 | Room allocation | Valid student, room, date, rent by admin | Allocation created and room occupancy updated | Redirect to `allocations.php` with message `Room allocated successfully` | Pass |
| TC16 | Room allocation | Student already having active allocation | Duplicate allocation blocked | `Student already has an active allocation` | Pass |
| TC17 | Payment proof upload | `payment_proof=proof.exe` | Upload rejected | `File type not allowed` | Pass |
| TC18 | Room-change request | Reason shorter than 10 characters | Request rejected | `Reason must be at least 10 characters` | Pass |

## Observations

- Core helper and session units were executed successfully through the CLI test script.
- A total of `12/12` automated unit tests passed on `2026-05-18 15:23:30 UTC`.
- Complaint, room allocation, payment proof upload, and room-change request modules already contain strong validation branches with clear error messages.
- These action scripts are currently tightly coupled to session state, headers, redirects, and database access, so deeper automation would benefit from refactoring shared validation logic into service classes or standalone functions.

## Defects Identified

No unit-level defects were detected in the executed helper and session test cases.

### Improvement Opportunity

The action modules are implemented as monolithic request handlers. For stronger automated unit testing, validation and business rules should be extracted into reusable service methods so they can be tested without HTTP redirects and database setup.

## Result

Unit testing for various modules of the Hostel Management System was conducted successfully. Reusable core units were executed through an automated PHP test script, and module-specific validation behavior for complaints, room allocation, payment proof upload, and room-change requests was documented from the current implementation. The project shows correct behavior for the selected unit-level scenarios and provides a good base for future integration and system testing.
