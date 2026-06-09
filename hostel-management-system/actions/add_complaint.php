<?php
/**
 * Add Complaint Action
 * Creates a new complaint ticket
 */

require_once '../config/config.php';

if (!$session->validateSession()) {
    header('Location: ' . buildPortalUrl('../pages/' . portalLoginPage()));
    exit;
}

try {
    SecurityHelper::requirePostAction($session);

    if (!$session->hasRole('student')) {
        throw new Exception('Only students can submit complaints');
    }

    $required_fields = ['title', 'category', 'description', 'priority'];

    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            throw new Exception(ucfirst(str_replace('_', ' ', $field)) . ' is required');
        }
    }

    $student_id = (int)$session->getUserId();
    $title = SecurityHelper::sanitizeString($_POST['title']);
    $category = SecurityHelper::sanitizeString($_POST['category']);
    $description = trim($_POST['description']);
    $priority = SecurityHelper::sanitizeString($_POST['priority']);

    $valid_categories = ['room', 'cleanliness', 'security', 'food', 'staff', 'other'];
    if (!in_array($category, $valid_categories, true)) {
        throw new Exception('Invalid complaint category');
    }

    $valid_priorities = ['low', 'medium', 'high', 'urgent'];
    if (!in_array($priority, $valid_priorities, true)) {
        throw new Exception('Invalid complaint priority');
    }

    if (strlen($title) < 5) {
        throw new Exception('Complaint title must be at least 5 characters');
    }

    if (strlen($description) < 10) {
        throw new Exception('Complaint description must be at least 10 characters');
    }

    $student = $db->getRow(
        "SELECT student_id FROM students WHERE student_id = ? AND is_active = 1",
        [$student_id],
        'i'
    );

    if (!$student) {
        throw new Exception('Student not found');
    }

    $allocation = $db->getRow(
        "SELECT room_id FROM room_allocations WHERE student_id = ? AND allocation_status = 'active' LIMIT 1",
        [$student_id],
        'i'
    );
    $room_id = $allocation['room_id'] ?? null;

    $result = $db->execute(
        "INSERT INTO complaints (
            student_id,
            room_id,
            title,
            category,
            description,
            priority,
            status,
            requested_by_student_id,
            requested_by_type
         ) VALUES (?, ?, ?, ?, ?, ?, 'open', ?, 'student')",
        [$student_id, $room_id, $title, $category, $description, $priority, $student_id],
        "iissssi"
    );

    if (!$result) {
        throw new Exception('Failed to create complaint');
    }

    $complaint_id = $db->getLastInsertId();

    SecurityHelper::logAudit(
        $db,
        null,
        'CREATE_COMPLAINT',
        'complaint',
        $complaint_id,
        null,
        [
            'student_id' => $student_id,
            'room_id' => $room_id,
            'title' => $title,
            'category' => $category,
            'priority' => $priority,
            'requested_by_type' => 'student'
        ]
    );

    header('Location: ' . buildPortalUrl('../pages/complaints.php', ['success' => 'Complaint registered successfully']));
    exit;
} catch (Exception $e) {
    $error = urlencode($e->getMessage());
    header('Location: ' . buildPortalUrl('../pages/complaints.php', ['error' => $e->getMessage()]));
    exit;
}
?>
