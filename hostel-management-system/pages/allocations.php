<?php
/**
 * Allocations Management Page
 * Handle student to room allocation
 */

require_once '../config/config.php';

$page_title = 'Room Allocations';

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
    // Fetch all allocations
    $query = "SELECT ra.allocation_id, ra.allocation_date, ra.expected_checkout_date,
                     s.student_id, s.first_name, s.last_name, s.registration_number,
                     r.room_id, r.room_number, r.room_type,
                     ra.allocation_status, ra.monthly_rent
              FROM room_allocations ra
              JOIN students s ON ra.student_id = s.student_id AND s.is_active = 1
              JOIN rooms r ON ra.room_id = r.room_id
              ORDER BY ra.allocation_date DESC";
    
    $allocations = $db->query($query);
    
    // Get available students and rooms
    $students_query = "SELECT student_id, CONCAT(first_name, ' ', last_name, ' (', registration_number, ')') as name 
                       FROM students WHERE is_active = 1 
                       ORDER BY first_name";
    $available_students = $db->query($students_query);
    
    $rooms_query = "SELECT room_id, room_number, capacity FROM rooms WHERE status IN ('available', 'occupied') 
                    ORDER BY room_number";
    $available_rooms = $db->query($rooms_query);
    
} catch (Exception $e) {
    error_log('Allocations error: ' . $e->getMessage());
    $error = 'Error loading allocations';
}

include '../includes/header.php';
?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>Room Allocations</h1>
        <a href="#allocateRoomModal" class="btn btn-primary">
            <i class="fas fa-plus"></i> New Allocation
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
            <?php if (!empty($allocations)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Room</th>
                                <th>Type</th>
                                <th>Allocation Date</th>
                                <th>Checkout Date</th>
                                <th>Rent/Month</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allocations as $allocation): ?>
                            <tr>
                                <td><?php echo SecurityHelper::sanitizeOutput($allocation['first_name'] . ' ' . $allocation['last_name']); ?></td>
                                <td><?php echo SecurityHelper::sanitizeOutput($allocation['room_number']); ?></td>
                                <td><?php echo ucfirst($allocation['room_type']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($allocation['allocation_date'])); ?></td>
                                <td><?php echo $allocation['expected_checkout_date'] ? date('M d, Y', strtotime($allocation['expected_checkout_date'])) : 'N/A'; ?></td>
                                <td>Rs. <?php echo number_format($allocation['monthly_rent'], 2); ?></td>
                                <td>
                                    <span class="badge <?php echo $allocation['allocation_status'] === 'active' ? 'badge-success' : 'badge-danger'; ?>">
                                        <?php echo ucfirst($allocation['allocation_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="../actions/checkout_allocation.php" class="d-inline" onsubmit="return confirm('Checkout student from this room?')">
                                        <?php echo renderPortalField(); ?>
                                        <?php echo SecurityHelper::renderCsrfTokenField($session); ?>
                                        <input type="hidden" name="allocation_id" value="<?php echo (int)$allocation['allocation_id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="fas fa-sign-out-alt"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted text-center">No allocations found.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Allocate Room Modal Form -->
    <div id="allocateRoomModal" class="modal">
        <div class="modal-content">
            <h2>Allocate Room to Student</h2>
            
            <form method="POST" action="../actions/allocate_room.php" class="form">
                <?php echo renderPortalField(); ?>
                <?php echo SecurityHelper::renderCsrfTokenField($session); ?>
                <div class="form-group">
                    <label>Select Student</label>
                    <select name="student_id" class="form-select" required>
                        <option value="">-- Select a Student --</option>
                        <?php foreach ($available_students as $student): ?>
                            <option value="<?php echo $student['student_id']; ?>">
                                <?php echo SecurityHelper::sanitizeOutput($student['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Select Room</label>
                    <select name="room_id" class="form-select" required>
                        <option value="">-- Select a Room --</option>
                        <?php foreach ($available_rooms as $room): ?>
                            <option value="<?php echo $room['room_id']; ?>">
                                <?php echo SecurityHelper::sanitizeOutput($room['room_number'] . ' (' . $room['capacity'] . ' capacity)'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="row">
                    <div class="col">
                        <div class="form-group">
                            <label>Allocation Date</label>
                            <input type="date" name="allocation_date" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    <div class="col">
                        <div class="form-group">
                            <label>Expected Checkout Date</label>
                            <input type="date" name="expected_checkout_date" class="form-control">
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Monthly Rent (Rs.)</label>
                    <input type="number" name="monthly_rent" class="form-control" required step="0.01" min="0">
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block">Allocate Room</button>
                </div>
            </form>
        </div>
    </div>

<?php include '../includes/footer.php'; ?>
