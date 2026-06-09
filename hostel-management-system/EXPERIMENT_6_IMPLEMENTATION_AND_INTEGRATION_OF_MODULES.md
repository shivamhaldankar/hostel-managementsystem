# Experiment 6: Implementation of Project and Integration of Modules

## Aim
To implement the modules of the Hostel Management System project and integrate them into a complete and functional system.

________________________________________

## Objective
- To understand modular software development in the Hostel Management System project
- To implement different modules independently
- To integrate all modules and ensure smooth interaction
- To perform testing after integration
- To verify proper communication between modules

________________________________________

## Tools / Requirements
- Programming Language: PHP
- Framework/Environment: XAMPP
- Database: MySQL / MariaDB
- IDE: VS Code / PyCharm
- Version Control: GitHub
- Frontend Tools: HTML, CSS, JavaScript
- Sample Dataset: Student details, room records, allocation records, payment records, complaint records, room-change requests

________________________________________

## Theory
In software engineering, a large project is divided into smaller functional modules to simplify development and maintenance. Each module performs a specific task. After successful implementation, all modules are integrated together to form the complete Hostel Management System.

The Hostel Management System consists of various modules such as user authentication, student management, room management, room allocation, payment handling, complaint management, room-change requests, and reporting. Integration testing ensures that all these modules interact correctly and work efficiently as a complete system.

________________________________________

## Modules of Hostel Management System Project

### 1. User Authentication Module
- Registration of admin/staff and student users
- Login and logout functionality
- Password validation
- Role-based access (Admin, Staff, Student)

### 2. Student Management Module
- Add student details
- Update student information
- Delete student records
- View student profiles

### 3. Room Management Module
- Add room details
- Update room information
- Delete room records
- View room availability and occupancy

### 4. Room Allocation Module
- Allocate rooms to students
- Checkout room allocations
- Update room occupancy
- Prevent duplicate active allocations

### 5. Payment Management Module
- Add payment records
- Update payment status
- View payment history
- Upload payment proof

### 6. Complaint Management Module
- Register complaints
- Update complaint status
- Track complaint history
- Manage complaint priorities

### 7. Room Change Request Module
- Submit room-change requests
- Review and approve/reject requests
- Update request status
- Track request history

### 8. Admin/Reporting Module
- Manage all users
- Monitor hostel activities
- Control access permissions
- Generate occupancy, payment, complaint, and audit reports

________________________________________

## Procedure

### Step 1: Identify Modules
The Hostel Management System was divided into multiple functional modules:
- Authentication Module
- Student Module
- Room Module
- Allocation Module
- Payment Module
- Complaint Module
- Room Change Request Module
- Admin/Report Module

### Step 2: Develop Individual Modules
- Separate code was written for each module.
- Functions, classes, pages, and action scripts were created independently.
- Unit testing was performed for each module.

Example:
- Login module tested with valid and invalid credentials.
- Allocation module tested for correct room assignment.
- Payment proof upload tested for valid image files.

### Step 3: Database Integration
- Database tables were created for users, students, rooms, allocations, payments, complaints, and room-change requests.
- Modules were connected with the database.
- CRUD operations were tested.

### Step 4: Module Integration
The modules were integrated incrementally:

1. Authentication connected with dashboard.
2. Student and room modules connected with database.
3. Room allocation integrated with students and rooms.
4. Payment module linked with allocations.
5. Complaint and room-change request modules integrated.
6. Admin/report module connected with all functionalities.

### Step 5: Handle Interfaces
- Proper form actions and function calls were used.
- Data flow between modules was verified.
- Compatibility issues were resolved.

### Step 6: Integration Testing
The complete system was tested for:
- Proper login functionality
- Correct database operations
- Successful room allocation
- Complaint registration and updates
- Payment record handling and proof uploads
- Role-based access control

### Step 7: Debugging
Errors identified during integration testing were fixed:
- Database connection issues
- Session handling errors
- Login validation problems
- Room occupancy update errors
- File upload handling issues

________________________________________

## Integration Strategy Used
The Incremental Integration approach was used:
- Modules were integrated one by one.
- Errors were identified and fixed at each stage.
- This reduced complexity and improved debugging.

________________________________________

## Testing Performed

| Module | Testing Performed | Result |
| --- | --- | --- |
| Login Module | Valid/Invalid Login Test | Passed |
| Student Module | Add/Edit/Delete Student | Passed |
| Room Module | Add/Edit/Delete Room | Passed |
| Allocation Module | Allocate and Checkout Room | Passed |
| Payment Module | Add Payment / Update Status | Passed |
| Complaint Module | Register and Update Complaint | Passed |
| Room Change Module | Submit and Review Request | Passed |
| Admin Module | User and Report Management | Passed |

________________________________________

## Important Code Snippets

### 1. Session Creation After Login

File: `config/SessionManager.php`

```php
public function createSession($user) {
    session_regenerate_id(true);

    $_SESSION['portal_sessions'][$this->current_portal] = [
        'user_id' => $user['user_id'],
        'email' => $user['email'],
        'full_name' => $user['full_name'],
        'role' => $user['role'],
        'csrf_token' => bin2hex(random_bytes(32))
    ];

    return true;
}
```

### 2. Login Verification and Redirection

File: `actions/login_process.php`

```php
$result = $db->getRow(
    "SELECT user_id, email, password_hash, full_name, role, is_active
     FROM users
     WHERE email = ? AND is_active = 1",
    [$email],
    's'
);

$password_matches = SecurityHelper::verifyPassword($password, $result['password_hash']);
$session->createSession($result);

header('Location: ' . buildPortalUrl('../pages/dashboard.php'));
exit;
```

### 3. Room Allocation with Transaction

File: `actions/allocate_room.php`

```php
$db->beginTransaction();

$result = $db->execute(
    "INSERT INTO room_allocations (room_id, student_id, allocation_date, expected_checkout_date, monthly_rent, allocation_status) 
     VALUES (?, ?, ?, ?, ?, 'active')",
    [$room_id, $student_id, $allocation_date, $expected_checkout_date, $monthly_rent],
    'iissd'
);

$db->execute(
    "UPDATE rooms SET current_occupancy = current_occupancy + 1, 
     status = IF(current_occupancy + 1 >= capacity, 'occupied', 'available')
     WHERE room_id = ?",
    [$room_id],
    'i'
);

$db->commit();
```

### 4. Complaint Submission by Student

File: `actions/add_complaint.php`

```php
if (!$session->hasRole('student')) {
    throw new Exception('Only students can submit complaints');
}

$result = $db->execute(
    "INSERT INTO complaints (
        student_id, room_id, title, category, description, priority, status
     ) VALUES (?, ?, ?, ?, ?, ?, 'open')",
    [$student_id, $room_id, $title, $category, $description, $priority],
    "iissss"
);
```

### 5. Payment Proof Upload and Database Update

File: `actions/upload_payment_proof.php`

```php
$validation = SecurityHelper::validateFileUpload(
    $_FILES['payment_proof'],
    ['jpg', 'jpeg', 'png'],
    MAX_UPLOAD_SIZE
);

if (!move_uploaded_file($_FILES['payment_proof']['tmp_name'], $destination)) {
    throw new Exception('Failed to upload payment proof image');
}

$db->execute(
    "UPDATE payments SET proof_image_path = ?, notes = ? WHERE payment_id = ?",
    [$proof_image_path, $updated_notes, $payment_id],
    'ssi'
);
```

________________________________________

## Result
All modules of the Hostel Management System project were implemented successfully and integrated into a complete functional system. The modules communicated correctly with each other and performed the required operations efficiently.

________________________________________

## Conclusion
The implementation and integration of modules in the Hostel Management System project were completed successfully. Modular development simplified coding, testing, and debugging. Integration testing ensured smooth interaction between all modules and improved overall system reliability and performance.
