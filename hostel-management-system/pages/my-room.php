<?php
/**
 * Student Room Details Page
 * Shows the logged-in student's current room and allocation details.
 */

require_once '../config/config.php';

$page_title = 'My Room';

if (!$session->validateSession()) {
    header('Location: ' . buildPortalUrl(portalLoginPage()));
    exit;
}

if (!$session->hasRole('student')) {
    header('Location: ' . buildPortalUrl('dashboard.php'));
    exit;
}

try {
    $student_id = $session->getUserId();

    $room_details = $db->getRow(
        "SELECT
            r.room_number,
            r.floor_number,
            r.room_type,
            r.capacity,
            r.current_occupancy,
            r.rent_amount,
            r.amenities,
            r.status,
            ra.allocation_date,
            ra.expected_checkout_date,
            ra.actual_checkout_date,
            ra.allocation_status,
            ra.monthly_rent,
            ra.notes
         FROM room_allocations ra
         JOIN rooms r ON ra.room_id = r.room_id
         WHERE ra.student_id = ? AND ra.allocation_status = 'active'
         LIMIT 1",
        [$student_id],
        'i'
    );
} catch (Exception $e) {
    error_log('My room page error: ' . $e->getMessage());
    $error = 'Error loading room details';
}

include '../includes/header.php';
?>

    <h1>My Room</h1>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <?php echo SecurityHelper::sanitizeOutput($error); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($room_details)): ?>
        <?php $amenities = decodeAmenities($room_details['amenities'] ?? null); ?>

        <div class="row">
            <div class="col">
                <div class="widget widget-success">
                    <div class="widget-title">Room Number</div>
                    <div class="widget-value"><?php echo SecurityHelper::sanitizeOutput($room_details['room_number']); ?></div>
                </div>
            </div>

            <div class="col">
                <div class="widget">
                    <div class="widget-title">Floor</div>
                    <div class="widget-value"><?php echo (int)$room_details['floor_number']; ?></div>
                </div>
            </div>

            <div class="col">
                <div class="widget widget-warning">
                    <div class="widget-title">Monthly Rent</div>
                    <div class="widget-value">Rs. <?php echo number_format((float)$room_details['monthly_rent'], 2); ?></div>
                </div>
            </div>

            <div class="col">
                <div class="widget widget-info">
                    <div class="widget-title">Occupancy</div>
                    <div class="widget-value"><?php echo (int)$room_details['current_occupancy']; ?> / <?php echo (int)$room_details['capacity']; ?></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Room Details</div>
            <div class="card-body">
                <p><strong>Room Type:</strong> <?php echo SecurityHelper::sanitizeOutput(ucfirst($room_details['room_type'])); ?></p>
                <p><strong>Status:</strong> <?php echo SecurityHelper::sanitizeOutput(ucfirst($room_details['status'])); ?></p>
                <p><strong>Allocation Date:</strong> <?php echo date('F d, Y', strtotime($room_details['allocation_date'])); ?></p>
                <p><strong>Expected Checkout:</strong> <?php echo !empty($room_details['expected_checkout_date']) ? date('F d, Y', strtotime($room_details['expected_checkout_date'])) : 'Not set'; ?></p>
                <p><strong>Actual Checkout:</strong> <?php echo !empty($room_details['actual_checkout_date']) ? date('F d, Y', strtotime($room_details['actual_checkout_date'])) : 'Not checked out'; ?></p>
                <p><strong>Standard Rent:</strong> Rs. <?php echo number_format((float)$room_details['rent_amount'], 2); ?></p>
                <p><strong>Allocation Status:</strong> <?php echo SecurityHelper::sanitizeOutput(ucfirst($room_details['allocation_status'])); ?></p>
                <p><strong>Allocation Notes:</strong> <?php echo !empty($room_details['notes']) ? nl2br(SecurityHelper::sanitizeOutput($room_details['notes'])) : 'No notes'; ?></p>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Amenities</div>
            <div class="card-body">
                <?php if (!empty($amenities)): ?>
                    <div class="row">
                        <?php foreach ($amenities as $amenity): ?>
                            <div class="col">
                                <div class="widget">
                                    <div class="widget-title">Amenity</div>
                                    <div class="widget-value"><?php echo SecurityHelper::sanitizeOutput(formatAmenity($amenity)); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted">No amenities listed for this room.</p>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-header">Room Details</div>
            <div class="card-body">
                <p class="text-muted">No active room allocation found for your account.</p>
            </div>
        </div>
    <?php endif; ?>

<?php
function decodeAmenities($rawAmenities) {
    if (empty($rawAmenities)) {
        return [];
    }

    $decoded = json_decode($rawAmenities, true);

    return is_array($decoded) ? $decoded : [];
}

function formatAmenity($amenity) {
    return ucwords(str_replace('_', ' ', $amenity));
}

include '../includes/footer.php';
?>
