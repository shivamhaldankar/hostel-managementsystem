<?php
/**
 * Update Student Action
 * Updates an existing student record
 */

require_once '../config/config.php';

if (!$session->validateSession() || !$session->hasRole('admin')) {
    header('Location: ' . buildPortalUrl('../pages/' . portalLoginPage()));
    exit;
}

try {
    SecurityHelper::requirePostAction($session);

    $required_fields = ['student_id', 'registration_number', 'first_name', 'last_name', 'email', 'phone', 'course', 'academic_year', 'date_of_birth', 'is_active'];

    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || $_POST[$field] === '') {
            throw new Exception(ucfirst(str_replace('_', ' ', $field)) . ' is required');
        }
    }

    $student_id = (int)$_POST['student_id'];
    $registration_number = trim(SecurityHelper::sanitizeString($_POST['registration_number']));
    $first_name = trim(SecurityHelper::sanitizeString($_POST['first_name']));
    $last_name = trim(SecurityHelper::sanitizeString($_POST['last_name']));
    $email = SecurityHelper::sanitizeEmail($_POST['email']);
    $phone = trim(SecurityHelper::sanitizeString($_POST['phone']));
    $course = trim(SecurityHelper::sanitizeString($_POST['course']));
    $academic_year = trim(SecurityHelper::sanitizeString($_POST['academic_year']));
    $date_of_birth = trim($_POST['date_of_birth']);
    $is_active = (int)$_POST['is_active'] === 1 ? 1 : 0;

    if ($student_id <= 0) {
        throw new Exception('Invalid student ID');
    }

    if ($email === false) {
        throw new Exception('Invalid email format');
    }

    if (!SecurityHelper::isValidPhone($phone)) {
        throw new Exception('Invalid phone number format');
    }

    if (!strtotime($date_of_birth)) {
        throw new Exception('Invalid date of birth');
    }

    $existing_student = $db->getRow(
        "SELECT student_id, registration_number, first_name, last_name, email, phone, course, academic_year, date_of_birth, is_active
         FROM students
         WHERE student_id = ?",
        [$student_id],
        'i'
    );

    if (!$existing_student) {
        throw new Exception('Student not found');
    }

    $duplicate_registration = $db->getRow(
        "SELECT student_id FROM students WHERE registration_number = ? AND student_id != ?",
        [$registration_number, $student_id],
        'si'
    );

    if ($duplicate_registration) {
        throw new Exception('Registration number already exists');
    }

    $duplicate_email = $db->getRow(
        "SELECT student_id FROM students WHERE email = ? AND student_id != ?",
        [$email, $student_id],
        'si'
    );

    if ($duplicate_email) {
        throw new Exception('Email address already registered');
    }

    $result = $db->execute(
        "UPDATE students
         SET registration_number = ?, first_name = ?, last_name = ?, email = ?, phone = ?, course = ?, academic_year = ?, date_of_birth = ?, is_active = ?
         WHERE student_id = ?",
        [$registration_number, $first_name, $last_name, $email, $phone, $course, $academic_year, $date_of_birth, $is_active, $student_id],
        'ssssssssii'
    );

    if ($result === false) {
        throw new Exception('Failed to update student: ' . ($db->getError() ?: 'Unknown database error'));
    }

    SecurityHelper::logAudit(
        $db,
        $session->getUserId(),
        'UPDATE_STUDENT',
        'student',
        $student_id,
        $existing_student,
        $_POST
    );

    header('Location: ' . buildPortalUrl('../pages/students.php', ['success' => 'Student updated successfully']));
    exit;
} catch (Exception $e) {
    $error = urlencode($e->getMessage());
    $student_id = isset($student_id) ? (int)$student_id : 0;
    header('Location: ' . buildPortalUrl('../pages/students.php', ['error' => $e->getMessage(), 'edit_student' => $student_id]));
    exit;
}
?>
