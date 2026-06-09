<?php
/**
 * Update Room Change Request Action
 * Staff/admin room change request workflow updates
 */

require_once '../config/config.php';

if (!$session->validateSession() || !$session->hasAnyRole(['admin', 'staff'])) {
    header('Location: ' . buildPortalUrl('../pages/' . portalLoginPage()));
    exit;
}

try {
    SecurityHelper::requirePostAction($session);

    if (empty($_POST['request_id']) || empty($_POST['status'])) {
        throw new Exception('Request and status are required');
    }

    $request_id = (int)$_POST['request_id'];
    $status = SecurityHelper::sanitizeString($_POST['status']);
    $admin_notes = trim($_POST['admin_notes'] ?? '');

    $valid_statuses = ['pending', 'approved', 'rejected', 'completed'];
    if (!in_array($status, $valid_statuses, true)) {
        throw new Exception('Invalid request status');
    }

    $request = $db->getRow(
        "SELECT request_id FROM room_change_requests WHERE request_id = ?",
        [$request_id],
        'i'
    );

    if (!$request) {
        throw new Exception('Room change request not found');
    }

    $reviewed_at = date('Y-m-d H:i:s');
    $updated = $db->execute(
        "UPDATE room_change_requests
         SET status = ?, admin_notes = ?, reviewed_by = ?, reviewed_at = ?
         WHERE request_id = ?",
        [
            $status,
            $admin_notes !== '' ? $admin_notes : null,
            $session->getUserId(),
            $reviewed_at,
            $request_id
        ],
        'ssisi'
    );

    if ($updated === false) {
        throw new Exception('Failed to update room change request');
    }

    header('Location: ' . buildPortalUrl('../pages/room-change-requests.php', ['success' => 'Room change request updated successfully']));
    exit;
} catch (Exception $e) {
    $error = urlencode($e->getMessage());
    header('Location: ' . buildPortalUrl('../pages/room-change-requests.php', ['error' => $e->getMessage()]));
    exit;
}
?>
