<?php
/**
 * Add Room Action
 * Inserts new room into database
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
    $required_fields = ['room_number', 'floor_number', 'room_type', 'capacity', 'rent_amount'];
    
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            throw new Exception(ucfirst(str_replace('_', ' ', $field)) . ' is required');
        }
    }
    
    // Sanitize inputs
    $room_number = SecurityHelper::sanitizeString($_POST['room_number']);
    $floor_number = (int)$_POST['floor_number'];
    $room_type = SecurityHelper::sanitizeString($_POST['room_type']);
    $capacity = (int)$_POST['capacity'];
    $rent_amount = (float)$_POST['rent_amount'];
    
    // Validate room type
    $valid_types = ['single', 'double', 'triple', 'quadruple'];
    if (!in_array($room_type, $valid_types)) {
        throw new Exception('Invalid room type');
    }
    
    // Validate capacity
    if ($capacity <= 0) {
        throw new Exception('Capacity must be greater than 0');
    }
    
    // Validate rent
    if ($rent_amount < 0) {
        throw new Exception('Rent amount cannot be negative');
    }
    
    // Check if room number already exists
    $check_query = "SELECT room_id FROM rooms WHERE room_number = ?";
    $existing = $db->getRow($check_query, [$room_number], 's');
    
    if ($existing) {
        throw new Exception('Room number already exists');
    }
    
    // Prepare amenities JSON
    $amenities = isset($_POST['amenities']) ? $_POST['amenities'] : [];
    $amenities_json = json_encode(array_map([SecurityHelper::class, 'sanitizeString'], $amenities));
    
    // Insert room into database
    $insert_query = "INSERT INTO rooms (room_number, floor_number, room_type, capacity, rent_amount, amenities, status) 
                     VALUES (?, ?, ?, ?, ?, ?, 'available')";
    
    $result = $db->execute(
        $insert_query,
        [$room_number, $floor_number, $room_type, $capacity, $rent_amount, $amenities_json],
        'sisids'
    );
    
    if (!$result) {
        throw new Exception('Failed to create room');
    }
    
    $room_id = $db->getLastInsertId();
    
    // Log audit
    SecurityHelper::logAudit(
        $db,
        $session->getUserId(),
        'CREATE_ROOM',
        'room',
        $room_id,
        null,
        $_POST
    );
    
    // Redirect with success
    header('Location: ' . buildPortalUrl('../pages/rooms.php', ['success' => 'Room created successfully']));
    exit;
    
} catch (Exception $e) {
    $error = urlencode($e->getMessage());
    header('Location: ' . buildPortalUrl('../pages/rooms.php', ['error' => $e->getMessage()]));
    exit;
}
?>
