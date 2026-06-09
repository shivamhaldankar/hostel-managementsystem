# User Manual

## 1. Introduction

This user manual explains how to install, access, and operate the Hostel Management System. The application supports two main user groups:

- Staff/Admin users
- Student users

The system is used for managing students, rooms, allocations, payments, complaints, and room-change requests.

## 2. System Requirements

### Hardware

- Standard desktop or laptop computer
- Minimum 4 GB RAM recommended

### Software

- Windows or Linux
- XAMPP or equivalent Apache + MySQL + PHP setup
- Web browser such as Chrome, Edge, or Firefox

### Application Requirements

- PHP
- MySQL/MariaDB
- Imported `hostel_management` database

## 3. Installation Procedure

### Step 1: Place the Project

Copy the project folder to:

```text
C:\xampp\htdocs\SOFTWARE\hostel-management-system
```

### Step 2: Start XAMPP Services

Start the following services in XAMPP:

- Apache
- MySQL

### Step 3: Create or Import Database

Import the main schema:

```sql
database/schema.sql
```

If using an older database, also apply required migrations:

- `database/student_auth_migration.sql`
- `database/add_complaints_module.sql`
- `database/payment_proof_migration.sql`
- `database/room_change_requests_migration.sql`
- `database/performance_indexes.sql` if required

Then run:

```powershell
C:\xampp\php\php.exe database\backfill_student_passwords.php
```

### Step 4: Verify Configuration

Open `config/config.php` and verify:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'hostel_management');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_PORT', 3306);
```

### Step 5: Open the Application

Open:

```text
http://localhost/SOFTWARE/hostel-management-system/
```

## 4. Login Process

### Staff/Admin Login

Open:

```text
http://localhost/SOFTWARE/hostel-management-system/pages/login.php
```

Default admin credentials:

- Email: `admin@hostel.com`
- Password: `Admin@123`

### Student Login

Open:

```text
http://localhost/SOFTWARE/hostel-management-system/pages/student-login.php
```

Student login details:

- Username: email or registration number
- Initial password: `registration_number@123`

## 5. Features and Functionalities

### Staff/Admin Features

- Login to admin portal
- View administrative dashboard
- Add, edit, and delete students
- Add, edit, and delete rooms
- Allocate rooms and perform checkout
- Add payment history and update payment status
- View complaints and update complaint status
- Review room-change requests
- View reports and recent activity

### Student Features

- Login to student portal
- View student dashboard
- View current room allocation
- View payment history
- Upload payment proof
- Submit complaints
- Submit room-change requests
- View profile details

## 6. Step-by-Step Usage Instructions

### A. Admin Workflow

#### 1. Add Student

1. Login as admin.
2. Open the `Students` page.
3. Click the option to add a new student.
4. Fill in student details.
5. Submit the form.

Expected result:
Student record is saved and can later be used for room allocation and student login.

#### 2. Add Room

1. Open the `Rooms` page.
2. Enter room number, type, capacity, and status.
3. Submit the room form.

Expected result:
Room record is stored and becomes available for allocation.

#### 3. Allocate Room

1. Open the `Allocations` page.
2. Select a student and a room.
3. Enter allocation date and monthly rent.
4. Submit the form.

Expected result:
Room allocation is created and room occupancy is updated.

#### 4. Add Payment History

1. Open the `Payments` page.
2. Select an active allocation.
3. Enter payment month, payment date, amount, method, and status.
4. Optionally attach a payment screenshot.
5. Submit the form.

Expected result:
Payment record is stored and displayed in the payment history table.

#### 5. Manage Complaints

1. Open the `Complaints` page.
2. Review submitted complaints.
3. Update status, priority, assignee, and notes.
4. Submit the update.

Expected result:
Complaint state is updated successfully.

#### 6. Review Room Change Requests

1. Open `Room Change Requests`.
2. Review pending student requests.
3. Update the status and notes.
4. Submit the change.

Expected result:
Request status is updated and review information is stored.

### B. Student Workflow

#### 1. Login

1. Open the student login page.
2. Enter email or registration number.
3. Enter password.
4. Submit the form.

Expected result:
Student dashboard opens.

#### 2. View Room Details

1. Open `My Room`.
2. View current room assignment, type, and allocation details.

#### 3. View Payments

1. Open `My Payments`.
2. Review payment history and payment status.

#### 4. Upload Payment Proof

1. Open `My Payments`.
2. Choose the payment record.
3. Enter an optional transaction reference.
4. Select a JPG, JPEG, or PNG file.
5. Submit the upload form.

Expected result:
Proof image is stored and linked to the payment record.

#### 5. Submit Complaint

1. Open `My Complaints`.
2. Enter complaint title, category, description, and priority.
3. Submit the form.

Expected result:
Complaint is created with open status.

#### 6. Submit Room Change Request

1. Open `Room Change`.
2. Enter preferred room type and reason.
3. Submit the form.

Expected result:
Request is saved with pending status.

## 7. Screenshots of Application

Insert screenshots in the following order while preparing the final PDF/manual:

- Screenshot 1: Staff/admin login page
- Screenshot 2: Student login page
- Screenshot 3: Dashboard page
- Screenshot 4: Students page
- Screenshot 5: Rooms page
- Screenshot 6: Allocations page
- Screenshot 7: Payments page
- Screenshot 8: Complaints page
- Screenshot 9: Room change requests page
- Screenshot 10: My Room page

## 8. Troubleshooting Guide

### Problem: Database connection error

Possible causes:

- MySQL is not running
- Wrong database credentials
- Wrong database name or port

Solution:

- Start MySQL in XAMPP
- Recheck `config/config.php`
- Verify the database import was completed

### Problem: Student login fails

Possible causes:

- Student password hash migration not applied
- Wrong email or registration number

Solution:

- Run `database/student_auth_migration.sql`
- Run `database/backfill_student_passwords.php`
- Verify the student account exists and is active

### Problem: Complaint or room-change page fails on older database

Possible causes:

- Missing migration scripts

Solution:

- Run `database/add_complaints_module.sql`
- Run `database/room_change_requests_migration.sql`

### Problem: Payment proof upload fails

Possible causes:

- Invalid file type
- File too large
- Payment proof migration not applied

Solution:

- Use only JPG, JPEG, or PNG files
- Keep file size within the allowed limit
- Run `database/payment_proof_migration.sql`

## 9. Contact / Support Information

For academic submission, support details may be filled in as:

- Project Name: Hostel Management System
- Maintainer: Project Developer / Student
- Environment: Local XAMPP setup
- Support Type: Project demonstration and documentation support

## 10. Notes for Submission

- Review spelling and formatting before exporting
- Add actual screenshots before generating the PDF
- Keep installation details aligned with the local lab environment
