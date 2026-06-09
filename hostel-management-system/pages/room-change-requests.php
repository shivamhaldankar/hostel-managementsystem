<?php
/**
 * Room Change Requests Page
 * Student request submission/history and staff/admin review workflow
 */

require_once '../config/config.php';

$page_title = 'Room Change Requests';
$is_student = $session->hasRole('student');

if (!$session->validateSession()) {
    header('Location: ' . buildPortalUrl(portalLoginPage()));
    exit;
}

try {
    if ($is_student) {
        $student_id = $session->getUserId();

        $current_room = $db->getRow(
            "SELECT
                r.room_number,
                r.room_type,
                ra.allocation_date
             FROM room_allocations ra
             JOIN rooms r ON ra.room_id = r.room_id
             WHERE ra.student_id = ? AND ra.allocation_status = 'active'
             LIMIT 1",
            [$student_id],
            'i'
        );

        $requests = $db->query(
            "SELECT
                rcr.request_id,
                rcr.preferred_room_type,
                rcr.reason,
                rcr.status,
                rcr.admin_notes,
                rcr.reviewed_at,
                rcr.created_at,
                rooms.room_number AS current_room_number
             FROM room_change_requests rcr
             LEFT JOIN rooms ON rcr.current_room_id = rooms.room_id
             WHERE rcr.student_id = ?
             ORDER BY rcr.created_at DESC",
            [$student_id],
            'i'
        );
    } else {
        $requests = $db->query(
            "SELECT
                rcr.request_id,
                rcr.preferred_room_type,
                rcr.reason,
                rcr.status,
                rcr.admin_notes,
                rcr.reviewed_at,
                rcr.created_at,
                rooms.room_number AS current_room_number,
                s.first_name,
                s.last_name,
                s.registration_number,
                reviewer.full_name AS reviewed_by_name
             FROM room_change_requests rcr
             JOIN students s ON rcr.student_id = s.student_id AND s.is_active = 1
             LEFT JOIN rooms ON rcr.current_room_id = rooms.room_id
             LEFT JOIN users reviewer ON rcr.reviewed_by = reviewer.user_id
             ORDER BY
                CASE rcr.status
                    WHEN 'pending' THEN 1
                    WHEN 'approved' THEN 2
                    WHEN 'completed' THEN 3
                    ELSE 4
                END,
                rcr.created_at DESC"
        );
    }

    $stats = $db->getRow(
        "SELECT
            COUNT(*) AS total_requests,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved_count,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_count
         FROM room_change_requests" . ($is_student ? " WHERE student_id = ?" : ""),
        $is_student ? [$student_id] : [],
        $is_student ? 'i' : ''
    );
} catch (Exception $e) {
    error_log('Room change requests page error: ' . $e->getMessage());
    $error = 'Error loading room change requests';
}

include '../includes/header.php';
?>

    <h1><?php echo $is_student ? 'Room Change Requests' : 'Room Change Request Desk'; ?></h1>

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
        <div class="alert alert-danger">
            <?php echo SecurityHelper::sanitizeOutput($error); ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col">
            <div class="widget">
                <div class="widget-title">Total Requests</div>
                <div class="widget-value"><?php echo (int)($stats['total_requests'] ?? 0); ?></div>
            </div>
        </div>
        <div class="col">
            <div class="widget widget-warning">
                <div class="widget-title">Pending</div>
                <div class="widget-value"><?php echo (int)($stats['pending_count'] ?? 0); ?></div>
            </div>
        </div>
        <div class="col">
            <div class="widget widget-success">
                <div class="widget-title">Approved</div>
                <div class="widget-value"><?php echo (int)($stats['approved_count'] ?? 0); ?></div>
            </div>
        </div>
        <div class="col">
            <div class="widget widget-info">
                <div class="widget-title">Completed</div>
                <div class="widget-value"><?php echo (int)($stats['completed_count'] ?? 0); ?></div>
            </div>
        </div>
    </div>

    <?php if ($is_student): ?>
        <div class="card">
            <div class="card-header">Request A Room Change</div>
            <div class="card-body">
                <?php if (!empty($current_room)): ?>
                    <p class="text-muted">
                        Current room: <?php echo SecurityHelper::sanitizeOutput($current_room['room_number']); ?>
                        (<?php echo SecurityHelper::sanitizeOutput(ucfirst($current_room['room_type'])); ?>),
                        allocated on <?php echo date('M d, Y', strtotime($current_room['allocation_date'])); ?>.
                    </p>

                    <form method="POST" action="../actions/add_room_change_request.php" class="form">
                        <?php echo renderPortalField(); ?>
                        <?php echo SecurityHelper::renderCsrfTokenField($session); ?>
                        <div class="form-group">
                            <label>Preferred Room Type</label>
                            <select name="preferred_room_type" class="form-select">
                                <option value="">No preference</option>
                                <option value="single">Single</option>
                                <option value="double">Double</option>
                                <option value="triple">Triple</option>
                                <option value="quadruple">Quadruple</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Reason</label>
                            <textarea name="reason" class="form-control" rows="5" required placeholder="Explain why you need a room change"></textarea>
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fas fa-exchange-alt"></i> Submit Request
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <p class="text-muted">You need an active room allocation before requesting a room change.</p>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header"><?php echo $is_student ? 'My Request History' : 'Room Change Request Register'; ?></div>
        <div class="card-body">
            <?php if (!empty($requests)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <?php if (!$is_student): ?>
                                    <th>Student</th>
                                <?php endif; ?>
                                <th>Current Room</th>
                                <th>Preferred Type</th>
                                <th>Reason</th>
                                <th>Status</th>
                                <th>Notes</th>
                                <th>Created</th>
                                <?php if (!$is_student): ?>
                                    <th>Actions</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $request): ?>
                                <tr>
                                    <?php if (!$is_student): ?>
                                        <td>
                                            <?php echo SecurityHelper::sanitizeOutput($request['first_name'] . ' ' . $request['last_name']); ?><br>
                                            <small><?php echo SecurityHelper::sanitizeOutput($request['registration_number']); ?></small>
                                        </td>
                                    <?php endif; ?>
                                    <td><?php echo SecurityHelper::sanitizeOutput($request['current_room_number'] ?? 'Unassigned'); ?></td>
                                    <td><?php echo SecurityHelper::sanitizeOutput(!empty($request['preferred_room_type']) ? ucfirst($request['preferred_room_type']) : 'No preference'); ?></td>
                                    <td><?php echo nl2br(SecurityHelper::sanitizeOutput($request['reason'])); ?></td>
                                    <td>
                                        <span class="badge <?php echo roomChangeStatusBadgeClass($request['status']); ?>">
                                            <?php echo SecurityHelper::sanitizeOutput(ucfirst($request['status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo !empty($request['admin_notes']) ? nl2br(SecurityHelper::sanitizeOutput($request['admin_notes'])) : '<span class="text-muted">No notes</span>'; ?>
                                        <?php if (!$is_student && !empty($request['reviewed_by_name'])): ?>
                                            <br><small>By <?php echo SecurityHelper::sanitizeOutput($request['reviewed_by_name']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M d, Y H:i', strtotime($request['created_at'])); ?></td>
                                    <?php if (!$is_student): ?>
                                        <td>
                                            <form method="POST" action="../actions/update_room_change_request.php" class="form">
                                                <?php echo renderPortalField(); ?>
                                                <?php echo SecurityHelper::renderCsrfTokenField($session); ?>
                                                <input type="hidden" name="request_id" value="<?php echo (int)$request['request_id']; ?>">
                                                <div class="form-group mb-1">
                                                    <select name="status" class="form-select" required>
                                                        <?php foreach (['pending', 'approved', 'rejected', 'completed'] as $status): ?>
                                                            <option value="<?php echo $status; ?>" <?php echo $request['status'] === $status ? 'selected' : ''; ?>>
                                                                <?php echo SecurityHelper::sanitizeOutput(ucfirst($status)); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="form-group mb-1">
                                                    <textarea name="admin_notes" class="form-control" rows="3" placeholder="Review notes"><?php echo SecurityHelper::sanitizeOutput($request['admin_notes'] ?? ''); ?></textarea>
                                                </div>
                                                <button type="submit" class="btn btn-sm btn-primary btn-block">Update</button>
                                            </form>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted text-center"><?php echo $is_student ? 'You have not submitted any room change requests yet.' : 'No room change requests found.'; ?></p>
            <?php endif; ?>
        </div>
    </div>

<?php
function roomChangeStatusBadgeClass($status) {
    switch ($status) {
        case 'approved':
            return 'badge-success';
        case 'completed':
            return 'badge-info';
        case 'rejected':
            return 'badge-danger';
        default:
            return 'badge-warning';
    }
}

include '../includes/footer.php';
?>
