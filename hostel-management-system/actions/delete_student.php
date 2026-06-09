<?php
/**
 * Delete Student Action
 * Soft delete of student record
 */

require_once '../config/config.php';

// Check authentication
if (!$session->validateSession() || !$session->hasRole('admin')) {
    header('Location: ' . buildPortalUrl('../pages/' . portalLoginPage()));
    exit;
}

try {
    SecurityHelper::requirePostAction($session);

    // Validate student ID
    if (empty($_POST['student_id'])) {
        throw new Exception('Student ID is required');
    }
    
    $student_id = (int)$_POST['student_id'];
    
    if ($student_id <= 0) {
        throw new Exception('Invalid student ID');
    }
    
    // Check if student exists
    $check_query = "SELECT student_id FROM students WHERE student_id = ?";
    $student = $db->getRow($check_query, [$student_id], 'i');
    
    if (!$student) {
        throw new Exception('Student not found');
    }
    
    // Soft delete student
    $delete_query = "UPDATE students SET is_active = 0 WHERE student_id = ?";
    
    $result = $db->execute($delete_query, [$student_id], 'i');
    
    if (!$result) {
        throw new Exception('Failed to delete student');
    }
    
    // Log audit
    SecurityHelper::logAudit(
        $db,
        $session->getUserId(),
        'DELETE_STUDENT',
        'student',
        $student_id
    );
    
    // Redirect with success
    header('Location: ' . buildPortalUrl('../pages/students.php', ['success' => 'Student deleted successfully']));
    exit;
    
} catch (Exception $e) {
    $error = urlencode($e->getMessage());
    header('Location: ' . buildPortalUrl('../pages/students.php', ['error' => $e->getMessage()]));
    exit;
}
?>
