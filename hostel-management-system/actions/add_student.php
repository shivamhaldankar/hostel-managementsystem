<?php
/**
 * Add Student Action
 * Inserts new student into database with validation
 */

require_once '../config/config.php';

// Check authentication
if (!$session->validateSession() || !$session->hasRole('admin')) {
    header('Location: ' . buildPortalUrl('../pages/' . portalLoginPage()));
    exit;
}

try {
    SecurityHelper::requirePostAction($session);

    // Validate required fields
    $required_fields = ['registration_number', 'first_name', 'last_name', 'email', 'phone', 'course', 'academic_year', 'date_of_birth'];
    
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            throw new Exception(ucfirst(str_replace('_', ' ', $field)) . ' is required');
        }
    }
    
    // Sanitize inputs
    $registration_number = trim(SecurityHelper::sanitizeString($_POST['registration_number']));
    $first_name = trim(SecurityHelper::sanitizeString($_POST['first_name']));
    $last_name = trim(SecurityHelper::sanitizeString($_POST['last_name']));
    $email = SecurityHelper::sanitizeEmail($_POST['email']);
    $phone = trim(SecurityHelper::sanitizeString($_POST['phone']));
    $course = trim(SecurityHelper::sanitizeString($_POST['course']));
    $academic_year = trim(SecurityHelper::sanitizeString($_POST['academic_year']));
    $date_of_birth = trim($_POST['date_of_birth']);
    $initial_password = $registration_number . '@123';

    if ($registration_number === '' || $first_name === '' || $last_name === '' || $phone === '' || $course === '' || $academic_year === '') {
        throw new Exception('Please fill in all required fields');
    }
    
    // Validate email
    if ($email === false) {
        throw new Exception('Invalid email format');
    }
    
    // Validate phone
    if (!SecurityHelper::isValidPhone($phone)) {
        throw new Exception('Invalid phone number format');
    }
    
    // Validate date
    if (!strtotime($date_of_birth)) {
        throw new Exception('Invalid date of birth');
    }
    
    // Check if registration number already exists
    $check_query = "SELECT student_id FROM students WHERE registration_number = ?";
    $existing = $db->getRow($check_query, [$registration_number], 's');
    
    if ($existing) {
        throw new Exception('Registration number already exists');
    }
    
    // Check if email already exists
    $email_check = "SELECT student_id FROM students WHERE email = ?";
    $email_exists = $db->getRow($email_check, [$email], 's');
    
    if ($email_exists) {
        throw new Exception('Email address already registered');
    }
    
    // Insert student into database
    $insert_query = "INSERT INTO students (registration_number, first_name, last_name, email, phone, course, academic_year, date_of_birth, password_hash) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $result = $db->execute(
        $insert_query,
        [$registration_number, $first_name, $last_name, $email, $phone, $course, $academic_year, $date_of_birth, SecurityHelper::hashPassword($initial_password)],
        'sssssssss'
    );
    
    if (!$result) {
        throw new Exception('Failed to create student: ' . ($db->getError() ?: 'Unknown database error'));
    }
    
    $student_id = $db->getLastInsertId();
    
    // Log audit
    SecurityHelper::logAudit(
        $db,
        $session->getUserId(),
        'CREATE_STUDENT',
        'student',
        $student_id,
        null,
        $_POST
    );
    
    // Redirect with success
    $success = urlencode('Student created successfully. Initial password is registration number + @123');
    header('Location: ' . buildPortalUrl('../pages/students.php', ['success' => urldecode($success)]));
    exit;
    
} catch (Exception $e) {
    $error = urlencode($e->getMessage());
    header('Location: ' . buildPortalUrl('../pages/students.php', ['error' => $e->getMessage()]));
    exit;
}
?>
