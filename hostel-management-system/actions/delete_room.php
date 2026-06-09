<?php
/**
 * Delete Room Action
 * Deletes a room when it has no allocation history
 */

require_once '../config/config.php';

if (!$session->validateSession() || !$session->hasRole('admin')) {
    header('Location: ' . buildPortalUrl('../pages/' . portalLoginPage()));
    exit;
}

try {
    SecurityHelper::requirePostAction($session);

    if (empty($_POST['room_id'])) {
        throw new Exception('Room ID is required');
    }

    $room_id = (int)$_POST['room_id'];

    if ($room_id <= 0) {
        throw new Exception('Invalid room ID');
    }

    $room = $db->getRow(
        "SELECT room_id, room_number, current_occupancy, status
         FROM rooms
         WHERE room_id = ?",
        [$room_id],
        'i'
    );

    if (!$room) {
        throw new Exception('Room not found');
    }

    $allocation_count = $db->getRow(
        "SELECT COUNT(*) AS total_allocations
         FROM room_allocations
         WHERE room_id = ?",
        [$room_id],
        'i'
    );

    if ((int)($allocation_count['total_allocations'] ?? 0) > 0) {
        throw new Exception('Room cannot be deleted because it has allocation history');
    }

    if ((int)$room['current_occupancy'] > 0) {
        throw new Exception('Room cannot be deleted while occupancy is greater than zero');
    }

    $result = $db->execute(
        "DELETE FROM rooms WHERE room_id = ?",
        [$room_id],
        'i'
    );

    if ($result === false) {
        throw new Exception('Failed to delete room: ' . ($db->getError() ?: 'Unknown database error'));
    }

    SecurityHelper::logAudit(
        $db,
        $session->getUserId(),
        'DELETE_ROOM',
        'room',
        $room_id,
        $room,
        null
    );

    header('Location: ' . buildPortalUrl('../pages/rooms.php', ['success' => 'Room deleted successfully']));
    exit;
} catch (Exception $e) {
    $error = urlencode($e->getMessage());
    header('Location: ' . buildPortalUrl('../pages/rooms.php', ['error' => $e->getMessage()]));
    exit;
}
?>
