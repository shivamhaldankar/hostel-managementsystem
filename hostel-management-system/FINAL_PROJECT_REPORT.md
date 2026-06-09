# Final Project Report

## Title Page

**Project Title:** Hostel Management System  
**Technology Stack:** PHP, MySQL, HTML, CSS, JavaScript  
**Project Type:** Web-Based Management System  
**Academic Experiment:** Experiment 10 - Preparation of Final Project Report and User Manual

## Certificate

This is to certify that the project titled **Hostel Management System** is a genuine record of the development, implementation, and testing work completed as part of the software engineering project requirements.

## Acknowledgement

The development of this project was completed with the support of faculty guidance, course material, and practical experimentation in software analysis, design, implementation, testing, and documentation. The project also benefited from iterative review of requirements, database structure, and user workflows.

## Abstract

The Hostel Management System is a server-rendered PHP/MySQL web application developed to simplify hostel administration and student self-service operations. The system supports staff/admin authentication, student authentication, student record management, room management, room allocation, payment history management, complaint handling, room-change requests, and reporting support. The project was designed for XAMPP-friendly deployment and focuses on clear role-based access, database consistency, and practical hostel workflows. Testing activities included strategy design, unit-level validation checks, and integration-level workflow verification. The project demonstrates how a modular web-based system can improve hostel record handling, reduce manual effort, and increase operational visibility.

## Table of Contents

1. Introduction
2. Literature Survey
3. System Analysis
4. System Design
5. Implementation
6. Testing
7. Results and Discussion
8. Conclusion and Future Scope
9. References
10. Appendices

## 1. Introduction

Hostel administration involves managing students, rooms, occupancy, payments, complaints, and room changes. Manual handling of these operations is time-consuming, error-prone, and difficult to monitor. The Hostel Management System was developed to digitize these activities and provide a role-based interface for both administration and students.

### Problem Statement

Traditional hostel management methods often suffer from:

- Difficulty in maintaining accurate student and room records
- Manual allocation and checkout errors
- Lack of centralized payment tracking
- Poor visibility into complaints and room-change requests
- Limited traceability of administrative actions

### Project Objectives

- To develop a centralized hostel management application
- To provide separate access for staff/admin and students
- To support room allocation and occupancy tracking
- To manage payment records and proof uploads
- To support complaint registration and resolution workflow
- To support student room-change requests
- To document and test the system thoroughly

## 2. Literature Survey

Web-based management systems are widely used to streamline institutional operations by centralizing data and automating repetitive administrative tasks. Hostel management systems commonly include modules for student registration, room assignment, payment tracking, and issue reporting. Modern implementations emphasize:

- Database-backed data consistency
- Role-based access control
- Secure authentication
- Workflow automation
- Reduced paperwork and manual dependency

This project follows these principles using a lightweight PHP/MySQL architecture suitable for academic and small institutional deployment.

## 3. System Analysis

### Existing System

In a manual or semi-manual hostel management setup, records are often maintained in notebooks, spreadsheets, or disconnected applications. This causes duplication, delayed updates, and limited reporting visibility.

### Proposed System

The proposed Hostel Management System offers:

- Centralized student and room management
- Role-aware authentication for staff/admin and students
- Controlled room allocation and checkout flow
- Payment history recording and proof upload
- Complaint and room-change workflows
- Dashboard-based visibility of operational summaries

### Functional Requirements

- Staff/admin login
- Student login
- Student management
- Room management
- Room allocation and checkout
- Payment history entry and status updates
- Student payment proof upload
- Complaint submission and status handling
- Student room details view
- Room-change request submission and review
- Audit-sensitive action logging

### Non-Functional Requirements

- Usability
- Maintainability
- Security through prepared statements and CSRF protection
- Reliability of room occupancy updates
- Compatibility with local XAMPP deployment

## 4. System Design

### Architecture

The project follows a server-rendered PHP design with a page/action split.

- `pages/` renders user-facing views
- `actions/` handles POST actions and data writes
- `config/` contains shared infrastructure such as database, session, and security helpers
- `includes/` contains common layout fragments

### Core Modules

#### Authentication Module

- Staff/admin login through `pages/login.php`
- Student login through `pages/student-login.php`
- Session creation and validation through `SessionManager`

#### Student Management Module

- Add, update, and delete student records
- Maintain academic and identification details

#### Room Management Module

- Add, update, and delete room records
- Track room number, capacity, type, status, and occupancy

#### Room Allocation Module

- Allocate rooms to students
- Prevent duplicate active allocations
- Update occupancy and room status
- Support checkout workflow

#### Payment Management Module

- Staff/admin can add payment history
- Students can view payment records
- Students can upload payment proof for existing records

#### Complaint Module

- Students can submit complaints
- Admin can update complaint status, priority, assignment, and notes

#### Room Change Request Module

- Students can submit room-change requests
- Staff/admin can review and update request status

### Database Design

Main tables used in the project:

- `users`
- `students`
- `rooms`
- `room_allocations`
- `payments`
- `complaints`
- `room_change_requests`
- `audit_logs`
- `maintenance_requests` in schema only

### Relationship Summary

- `room_allocations` connects students and rooms
- `payments` connects to room allocations
- `complaints` connect to students and optionally rooms
- `room_change_requests` connect students to their current room
- `audit_logs` record user-based actions

## 5. Implementation

### Technology Used

- PHP
- MySQL/MariaDB
- HTML
- CSS
- JavaScript
- XAMPP

### Important Configuration

Database configuration is defined in `config/config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'hostel_management');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_PORT', 3306);
```

### Major Implemented Features

- Staff/admin and student sign-in
- Role-aware dashboard
- Student record management
- Room management
- Room allocation and checkout
- Payment history entry and status update
- Student payment proof upload
- Complaint submission and resolution workflow
- Student room view
- Room-change request workflow
- CSV-capable reporting support

### Security Features

- MySQLi prepared statements
- Session-based authentication
- CSRF protection on state-changing forms
- Password hashing and verification
- Login throttling for repeated sign-in failures
- Input sanitization and output encoding

## 6. Testing

Testing work for this project was documented in the earlier experiments:

- [EXPERIMENT_7_TESTING_STRATEGY.md](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/EXPERIMENT_7_TESTING_STRATEGY.md)
- [EXPERIMENT_8_UNIT_TESTING.md](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/EXPERIMENT_8_UNIT_TESTING.md)
- [EXPERIMENT_9_INTEGRATION_TESTING.md](/c:/xampp/htdocs/SOFTWARE/hostel-management-system/EXPERIMENT_9_INTEGRATION_TESTING.md)

### Testing Summary

- Test strategy and scenario design were completed
- Core helper and session modules were unit tested
- `12/12` automated unit tests passed in the CLI harness
- Integration flows were documented for login, dashboard, allocation, payments, complaints, and room-change workflows

### Sample Tested Areas

- Valid and invalid login flow
- Room allocation logic
- Complaint submission validation
- File upload validation
- Session and CSRF verification
- Payment record flow

## 7. Results and Discussion

The Hostel Management System was implemented successfully and supports the core workflows identified during system analysis. The project demonstrates stable interaction between user authentication, room allocation, payment management, complaint handling, and room-change requests. The use of dashboards and role-based pages improves usability and operational clarity.

### Key Outcomes

- Centralized hostel records can be maintained digitally
- Students and staff/admin have separated interfaces and responsibilities
- Room occupancy and allocation behavior are tracked consistently
- Payment records and proof attachments improve traceability
- Complaint and request workflows improve communication

### Discussion

The application is suitable for local institutional deployment and academic demonstration. The architecture is simple and understandable, making it appropriate for educational use and future extension. Some workflows remain intentionally lightweight, especially around password reset, maintenance request management, and deeper report automation.

## 8. Conclusion and Future Scope

### Conclusion

The Hostel Management System achieved its objective of providing a practical web-based platform for hostel operations. The project covers major management workflows, uses a structured database design, applies basic security controls, and includes supporting testing and documentation. It is a functional and maintainable software project for academic submission and small-scale operational use.

### Future Scope

- Password reset and stronger account recovery
- Maintenance request management UI
- Full room-change fulfillment linked to real re-allocation
- More advanced reporting and analytics
- Better production configuration separation
- Optional email or notification support
- Stronger audit and approval workflows

## 9. References

- PHP Manual
- MySQL Documentation
- XAMPP Documentation
- Course notes on software engineering, testing, and database systems
- Project files and implementation documents in this repository

## 10. Appendices

### Appendix A: Project Structure

```text
hostel-management-system/
|-- actions/
|-- config/
|-- css/
|-- database/
|-- includes/
|-- js/
|-- logs/
|-- pages/
|-- tests/
|-- README.md
|-- QUICKSTART.md
|-- ARCHITECTURE.md
|-- DATABASE_ARCHITECTURE.md
`-- EXPERIMENT_7_TESTING_STRATEGY.md
```

### Appendix B: Default Credentials

**Admin**

- Email: `admin@hostel.com`
- Password: `Admin@123`

**Student**

- Login using email or registration number
- Initial password format: `registration_number@123`

### Appendix C: Screenshot Placeholders

- Insert screenshot of admin login page
- Insert screenshot of student login page
- Insert screenshot of dashboard
- Insert screenshot of students page
- Insert screenshot of rooms page
- Insert screenshot of allocations page
- Insert screenshot of payments page
- Insert screenshot of complaints page
- Insert screenshot of room-change request page
