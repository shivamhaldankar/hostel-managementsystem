<?php
/**
 * Update Room Action
 * Updates an existing room record
 */

require_once '../config/config.php';

if (!$session->validateSession() || !$session->hasRole('admin')) {
    header('Location: ' . buildPortalUrl('../pages/' . portalLoginPage()));
    exit;
}

try {
    SecurityHelper::requirePostAction($session);

    $required_fields = ['room_id', 'room_number', 'floor_number', 'room_type', 'capacity', 'rent_amount', 'status'];

    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || $_POST[$field] === '') {
            throw new Exception(ucfirst(str_replace('_', ' ', $field)) . ' is required');
        }
    }

    $room_id = (int)$_POST['room_id'];
    $room_number = trim(SecurityHelper::sanitizeString($_POST['room_number']));
    $floor_number = (int)$_POST['floor_number'];
    $room_type = trim(SecurityHelper::sanitizeString($_POST['room_type']));
    $capacity = (int)$_POST['capacity'];
    $rent_amount = (float)$_POST['rent_amount'];
    $status = trim(SecurityHelper::sanitizeString($_POST['status']));
    $amenities = isset($_POST['amenities']) && is_array($_POST['amenities']) ? $_POST['amenities'] : [];

    if ($room_id <= 0) {
        throw new Exception('Invalid room ID');
    }

    $valid_types = ['single', 'double', 'triple', 'quadruple'];
    if (!in_array($room_type, $valid_types, true)) {
        throw new Exception('Invalid room type');
    }

    $valid_statuses = ['available', 'occupied', 'maintenance', 'reserved'];
    if (!in_array($status, $valid_statuses, true)) {
        throw new Exception('Invalid room status');
    }

    if ($capacity <= 0) {
        throw new Exception('Capacity must be greater than 0');
    }

    if ($rent_amount < 0) {
        throw new Exception('Rent amount cannot be negative');
    }

    $existing_room = $db->getRow(
        "SELECT room_id, room_number, floor_number, room_type, capacity, rent_amount, amenities, status, current_occupancy
         FROM rooms
         WHERE room_id = ?",
        [$room_id],
        'i'
    );

    if (!$existing_room) {
        throw new Exception('Room not found');
    }

    if ((int)$existing_room['current_occupancy'] > $capacity) {
        throw new Exception('Capacity cannot be lower than current occupancy');
    }

    $duplicate_room = $db->getRow(
        "SELECT room_id FROM rooms WHERE room_number = ? AND room_id != ?",
        [$room_number, $room_id],
        'si'
    );

    if ($duplicate_room) {
        throw new Exception('Room number already exists');
    }

    $amenities_json = json_encode(array_map([SecurityHelper::class, 'sanitizeString'], $amenities));

    $result = $db->execute(
        "UPDATE rooms
         SET room_number = ?, floor_number = ?, room_type = ?, capacity = ?, rent_amount = ?, amenities = ?, status = ?
         WHERE room_id = ?",
        [$room_number, $floor_number, $room_type, $capacity, $rent_amount, $amenities_json, $status, $room_id],
        'sisidssi'
    );

    if ($result === false) {
        throw new Exception('Failed to update room: ' . ($db->getError() ?: 'Unknown database error'));
    }

    SecurityHelper::logAudit(
        $db,
        $session->getUserId(),
        'UPDATE_ROOM',
        'room',
        $room_id,
        $existing_room,
        $_POST
    );

    header('Location: ' . buildPortalUrl('../pages/rooms.php', ['success' => 'Room updated successfully']));
    exit;
} catch (Exception $e) {
    $error = urlencode($e->getMessage());
    $room_id = isset($room_id) ? (int)$room_id : 0;
    header('Location: ' . buildPortalUrl('../pages/rooms.php', ['error' => $e->getMessage(), 'edit_room' => $room_id]));
    exit;
}
?>
