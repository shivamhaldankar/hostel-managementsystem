<?php
/**
 * Rooms Management Page
 * Manage hostel rooms, capacity, and status
 */

require_once '../config/config.php';

$page_title = 'Rooms Management';

// Check authentication and authorization
if (!$session->validateSession()) {
    header('Location: ' . buildPortalUrl(portalLoginPage()));
    exit;
}

if (!$session->hasRole('admin')) {
    header('Location: ' . buildPortalUrl('dashboard.php'));
    exit;
}

try {
    // Fetch all rooms with occupancy info
    $query = "SELECT r.room_id, r.room_number, r.floor_number, r.room_type, r.capacity,
                     r.current_occupancy, r.rent_amount, r.amenities, r.status,
                     COUNT(ra.allocation_id) as active_count
              FROM rooms r
              LEFT JOIN room_allocations ra ON r.room_id = ra.room_id AND ra.allocation_status = 'active'
              GROUP BY r.room_id
              ORDER BY r.room_number";
    
    $rooms = $db->query($query);
    
} catch (Exception $e) {
    error_log('Rooms list error: ' . $e->getMessage());
    $error = 'Error loading rooms';
}

include '../includes/header.php';
?>

    <?php $show_add_room_modal = isset($_GET['error']) && !isset($_GET['edit_room']); ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>Rooms Management</h1>
        <a href="#addRoomModal" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Room
        </a>
    </div>
    
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <?php echo SecurityHelper::sanitizeOutput($_GET['success']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger">
            <?php echo SecurityHelper::sanitizeOutput($_GET['error']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-body">
            <?php if (!empty($rooms)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Room #</th>
                                <th>Floor</th>
                                <th>Type</th>
                                <th>Capacity</th>
                                <th>Current</th>
                                <th>Rent</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rooms as $room): ?>
                            <tr>
                                <td><strong><?php echo SecurityHelper::sanitizeOutput($room['room_number']); ?></strong></td>
                                <td><?php echo SecurityHelper::sanitizeOutput($room['floor_number']); ?></td>
                                <td><span class="badge badge-info"><?php echo ucfirst($room['room_type']); ?></span></td>
                                <td><?php echo $room['capacity']; ?></td>
                                <td>
                                    <span class="progress-bar" style="width: <?php echo ($room['active_count']/$room['capacity']*100); ?>%">
                                        <?php echo $room['active_count']; ?>
                                    </span>
                                </td>
                                <td>Rs. <?php echo number_format($room['rent_amount'], 2); ?></td>
                                <td>
                                    <span class="badge <?php echo $room['status'] === 'available' ? 'badge-success' : ($room['status'] === 'occupied' ? 'badge-warning' : 'badge-danger'); ?>">
                                        <?php echo ucfirst($room['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="#editRoomModal<?php echo (int)$room['room_id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form method="POST" action="../actions/delete_room.php" class="d-inline" onsubmit="return confirm('Delete this room? This only works if the room has no allocation history.');">
                                        <?php echo renderPortalField(); ?>
                                        <?php echo SecurityHelper::renderCsrfTokenField($session); ?>
                                        <input type="hidden" name="room_id" value="<?php echo (int)$room['room_id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted text-center">No rooms found.</p>
            <?php endif; ?>
        </div>
    </div>

    <?php foreach ($rooms as $room): ?>
        <?php $room_amenities = json_decode($room['amenities'] ?? '[]', true) ?: []; ?>
        <div id="editRoomModal<?php echo (int)$room['room_id']; ?>" class="modal<?php echo (isset($_GET['edit_room']) && (int)$_GET['edit_room'] === (int)$room['room_id']) ? ' active' : ''; ?>">
            <div class="modal-content">
                <h2>Edit Room</h2>

                <form method="POST" action="../actions/update_room.php" class="form">
                    <?php echo renderPortalField(); ?>
                    <?php echo SecurityHelper::renderCsrfTokenField($session); ?>
                    <input type="hidden" name="room_id" value="<?php echo (int)$room['room_id']; ?>">

                    <div class="form-group">
                        <label>Room Number</label>
                        <input type="text" name="room_number" class="form-control" required value="<?php echo SecurityHelper::sanitizeOutput($room['room_number']); ?>">
                    </div>

                    <div class="row">
                        <div class="col">
                            <div class="form-group">
                                <label>Floor Number</label>
                                <input type="number" name="floor_number" class="form-control" required value="<?php echo (int)$room['floor_number']; ?>">
                            </div>
                        </div>
                        <div class="col">
                            <div class="form-group">
                                <label>Room Type</label>
                                <select name="room_type" class="form-select" required>
                                    <option value="single" <?php echo $room['room_type'] === 'single' ? 'selected' : ''; ?>>Single</option>
                                    <option value="double" <?php echo $room['room_type'] === 'double' ? 'selected' : ''; ?>>Double</option>
                                    <option value="triple" <?php echo $room['room_type'] === 'triple' ? 'selected' : ''; ?>>Triple</option>
                                    <option value="quadruple" <?php echo $room['room_type'] === 'quadruple' ? 'selected' : ''; ?>>Quadruple</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col">
                            <div class="form-group">
                                <label>Capacity</label>
                                <input type="number" name="capacity" class="form-control" required min="1" value="<?php echo (int)$room['capacity']; ?>">
                            </div>
                        </div>
                        <div class="col">
                            <div class="form-group">
                                <label>Monthly Rent (Rs.)</label>
                                <input type="number" name="rent_amount" class="form-control" required step="0.01" min="0" value="<?php echo SecurityHelper::sanitizeOutput($room['rent_amount']); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-select" required>
                            <option value="available" <?php echo $room['status'] === 'available' ? 'selected' : ''; ?>>Available</option>
                            <option value="occupied" <?php echo $room['status'] === 'occupied' ? 'selected' : ''; ?>>Occupied</option>
                            <option value="maintenance" <?php echo $room['status'] === 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                            <option value="reserved" <?php echo $room['status'] === 'reserved' ? 'selected' : ''; ?>>Reserved</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Amenities</label>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem;">
                            <label><input type="checkbox" name="amenities[]" value="bed" <?php echo in_array('bed', $room_amenities, true) ? 'checked' : ''; ?>> Bed</label>
                            <label><input type="checkbox" name="amenities[]" value="wardrobe" <?php echo in_array('wardrobe', $room_amenities, true) ? 'checked' : ''; ?>> Wardrobe</label>
                            <label><input type="checkbox" name="amenities[]" value="desk" <?php echo in_array('desk', $room_amenities, true) ? 'checked' : ''; ?>> Desk</label>
                            <label><input type="checkbox" name="amenities[]" value="fan" <?php echo in_array('fan', $room_amenities, true) ? 'checked' : ''; ?>> Fan</label>
                            <label><input type="checkbox" name="amenities[]" value="ac" <?php echo in_array('ac', $room_amenities, true) ? 'checked' : ''; ?>> A/C</label>
                            <label><input type="checkbox" name="amenities[]" value="wifi" <?php echo in_array('wifi', $room_amenities, true) ? 'checked' : ''; ?>> WiFi</label>
                        </div>
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn btn-primary btn-block">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
    
    <!-- Add Room Modal Form -->
    <div id="addRoomModal" class="modal<?php echo $show_add_room_modal ? ' active' : ''; ?>">
        <div class="modal-content">
            <h2>Add New Room</h2>
            
            <form method="POST" action="../actions/add_room.php" class="form">
                <?php echo renderPortalField(); ?>
                <?php echo SecurityHelper::renderCsrfTokenField($session); ?>
                <div class="form-group">
                    <label>Room Number</label>
                    <input type="text" name="room_number" class="form-control" required>
                </div>
                
                <div class="row">
                    <div class="col">
                        <div class="form-group">
                            <label>Floor Number</label>
                            <input type="number" name="floor_number" class="form-control" required>
                        </div>
                    </div>
                    <div class="col">
                        <div class="form-group">
                            <label>Room Type</label>
                            <select name="room_type" class="form-select" required>
                                <option value="">Select Type</option>
                                <option value="single">Single</option>
                                <option value="double">Double</option>
                                <option value="triple">Triple</option>
                                <option value="quadruple">Quadruple</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col">
                        <div class="form-group">
                            <label>Capacity</label>
                            <input type="number" name="capacity" class="form-control" required min="1">
                        </div>
                    </div>
                    <div class="col">
                        <div class="form-group">
                            <label>Monthly Rent (Rs.)</label>
                            <input type="number" name="rent_amount" class="form-control" required step="0.01" min="0">
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Amenities</label>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem;">
                        <label><input type="checkbox" name="amenities[]" value="bed"> Bed</label>
                        <label><input type="checkbox" name="amenities[]" value="wardrobe"> Wardrobe</label>
                        <label><input type="checkbox" name="amenities[]" value="desk"> Desk</label>
                        <label><input type="checkbox" name="amenities[]" value="fan"> Fan</label>
                        <label><input type="checkbox" name="amenities[]" value="ac"> A/C</label>
                        <label><input type="checkbox" name="amenities[]" value="wifi"> WiFi</label>
                    </div>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block">Create Room</button>
                </div>
            </form>
        </div>
    </div>

<?php include '../includes/footer.php'; ?>
