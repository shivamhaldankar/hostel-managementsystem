<?php
/**
 * Checkout Allocation Action
 * Completes an active allocation and updates room occupancy
 */

require_once '../config/config.php';

if (!$session->validateSession() || !$session->hasRole('admin')) {
    header('Location: ' . buildPortalUrl('../pages/' . portalLoginPage()));
    exit;
}

try {
    SecurityHelper::requirePostAction($session);

    if (empty($_POST['allocation_id'])) {
        throw new Exception('Allocation ID is required');
    }

    $allocation_id = (int)$_POST['allocation_id'];

    if ($allocation_id <= 0) {
        throw new Exception('Invalid allocation ID');
    }

    $allocation = $db->getRow(
        "SELECT allocation_id, room_id, student_id, allocation_status, actual_checkout_date
         FROM room_allocations
         WHERE allocation_id = ?",
        [$allocation_id],
        'i'
    );

    if (!$allocation) {
        throw new Exception('Allocation not found');
    }

    if ($allocation['allocation_status'] !== 'active') {
        throw new Exception('Only active allocations can be checked out');
    }

    $room = $db->getRow(
        "SELECT room_id, room_number, capacity, current_occupancy, status
         FROM rooms
         WHERE room_id = ?",
        [$allocation['room_id']],
        'i'
    );

    if (!$room) {
        throw new Exception('Room not found for this allocation');
    }

    $checkout_date = date('Y-m-d');

    $db->beginTransaction();

    try {
        $result = $db->execute(
            "UPDATE room_allocations
             SET allocation_status = 'completed', actual_checkout_date = ?
             WHERE allocation_id = ?",
            [$checkout_date, $allocation_id],
            'si'
        );

        if ($result === false) {
            throw new Exception('Failed to update allocation status');
        }

        $occupancy_result = $db->execute(
            "UPDATE rooms
             SET current_occupancy = GREATEST(current_occupancy - 1, 0),
                 status = CASE
                     WHEN status = 'maintenance' THEN 'maintenance'
                     WHEN GREATEST(current_occupancy - 1, 0) >= capacity THEN 'occupied'
                     ELSE 'available'
                 END
             WHERE room_id = ?",
            [$allocation['room_id']],
            'i'
        );

        if ($occupancy_result === false) {
            throw new Exception('Failed to update room occupancy');
        }

        SecurityHelper::logAudit(
            $db,
            $session->getUserId(),
            'CHECKOUT_ALLOCATION',
            'room_allocation',
            $allocation_id,
            $allocation,
            ['actual_checkout_date' => $checkout_date, 'allocation_status' => 'completed']
        );

        $db->commit();
    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }

    header('Location: ' . buildPortalUrl('../pages/allocations.php', ['success' => 'Student checked out successfully']));
    exit;
} catch (Exception $e) {
    $error = urlencode($e->getMessage());
    header('Location: ' . buildPortalUrl('../pages/allocations.php', ['error' => $e->getMessage()]));
    exit;
}
?>
