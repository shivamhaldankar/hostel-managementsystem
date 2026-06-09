<?php
/**
 * Add Room Change Request Action
 * Student self-service room change request submission
 */

require_once '../config/config.php';

if (!$session->validateSession() || !$session->hasRole('student')) {
    header('Location: ' . buildPortalUrl('../pages/' . portalLoginPage()));
    exit;
}

try {
    SecurityHelper::requirePostAction($session);

    if (empty($_POST['reason'])) {
        throw new Exception('Reason is required');
    }

    $student_id = (int)$session->getUserId();
    $preferred_room_type = !empty($_POST['preferred_room_type']) ? SecurityHelper::sanitizeString($_POST['preferred_room_type']) : null;
    $reason = trim($_POST['reason']);

    $valid_room_types = ['single', 'double', 'triple', 'quadruple'];
    if ($preferred_room_type !== null && !in_array($preferred_room_type, $valid_room_types, true)) {
        throw new Exception('Invalid preferred room type');
    }

    if (strlen($reason) < 10) {
        throw new Exception('Reason must be at least 10 characters');
    }

    $allocation = $db->getRow(
        "SELECT room_id
         FROM room_allocations
         WHERE student_id = ? AND allocation_status = 'active'
         LIMIT 1",
        [$student_id],
        'i'
    );

    if (!$allocation) {
        throw new Exception('No active room allocation found');
    }

    $created = $db->execute(
        "INSERT INTO room_change_requests (
            student_id,
            current_room_id,
            preferred_room_type,
            reason,
            status
         ) VALUES (?, ?, ?, ?, 'pending')",
        [
            $student_id,
            $allocation['room_id'],
            $preferred_room_type,
            $reason
        ],
        'iiss'
    );

    if ($created === false) {
        throw new Exception('Failed to submit room change request');
    }

    header('Location: ' . buildPortalUrl('../pages/room-change-requests.php', ['success' => 'Room change request submitted successfully']));
    exit;
} catch (Exception $e) {
    $error = urlencode($e->getMessage());
    header('Location: ' . buildPortalUrl('../pages/room-change-requests.php', ['error' => $e->getMessage()]));
    exit;
}
?>
