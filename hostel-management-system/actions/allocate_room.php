<?php
/**
 * Allocate Room Action
 * Assigns student to room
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
    if (empty($_POST['student_id']) || empty($_POST['room_id']) || empty($_POST['allocation_date']) || empty($_POST['monthly_rent'])) {
        throw new Exception('All fields are required');
    }
    
    $student_id = (int)$_POST['student_id'];
    $room_id = (int)$_POST['room_id'];
    $allocation_date = $_POST['allocation_date'];
    $expected_checkout_date = $_POST['expected_checkout_date'] ?? null;
    $monthly_rent = (float)$_POST['monthly_rent'];
    
    // Validate student exists
    $student_check = "SELECT student_id FROM students WHERE student_id = ? AND is_active = 1";
    $student = $db->getRow($student_check, [$student_id], 'i');
    
    if (!$student) {
        throw new Exception('Student not found');
    }
    
    // Validate room exists
    $room_check = "SELECT room_id, capacity FROM rooms WHERE room_id = ?";
    $room = $db->getRow($room_check, [$room_id], 'i');
    
    if (!$room) {
        throw new Exception('Room not found');
    }
    
    // Check if student already has active allocation
    $active_check = "SELECT allocation_id FROM room_allocations 
                     WHERE student_id = ? AND allocation_status = 'active'";
    $active = $db->getRow($active_check, [$student_id], 'i');
    
    if ($active) {
        throw new Exception('Student already has an active allocation');
    }
    
    // Begin transaction
    $db->beginTransaction();
    
    try {
        // Insert allocation
        $insert_query = "INSERT INTO room_allocations (room_id, student_id, allocation_date, expected_checkout_date, monthly_rent, allocation_status) 
                         VALUES (?, ?, ?, ?, ?, 'active')";
        
        $result = $db->execute(
            $insert_query,
            [$room_id, $student_id, $allocation_date, $expected_checkout_date, $monthly_rent],
            'iissd'
        );
        
        if (!$result) {
            throw new Exception('Failed to create allocation');
        }
        
        $allocation_id = $db->getLastInsertId();
        
        // Update room occupancy
        $update_occupancy = "UPDATE rooms SET current_occupancy = current_occupancy + 1, 
                             status = IF(current_occupancy + 1 >= capacity, 'occupied', 'available')
                             WHERE room_id = ?";
        
        if (!$db->execute($update_occupancy, [$room_id], 'i')) {
            throw new Exception('Failed to update room occupancy');
        }
        
        // Log audit
        SecurityHelper::logAudit(
            $db,
            $session->getUserId(),
            'CREATE_ALLOCATION',
            'room_allocation',
            $allocation_id,
            null,
            $_POST
        );
        
        // Commit transaction
        $db->commit();
        
        // Redirect with success
        header('Location: ' . buildPortalUrl('../pages/allocations.php', ['success' => 'Room allocated successfully']));
        exit;
        
    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    $error = urlencode($e->getMessage());
    header('Location: ' . buildPortalUrl('../pages/allocations.php', ['error' => $e->getMessage()]));
    exit;
}
?>
