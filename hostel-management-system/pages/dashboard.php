<?php
/**
 * Dashboard Page
 * Main dashboard showing statistics and overview
 */

require_once '../config/config.php';

$page_title = 'Dashboard';

if (!$session->validateSession()) {
    header('Location: ' . buildPortalUrl(portalLoginPage()));
    exit;
}

$is_student = $session->hasRole('student');

try {
    if ($is_student) {
        $student_id = $session->getUserId();

        $student = $db->getRow(
            "SELECT
                CONCAT(first_name, ' ', last_name) AS full_name,
                registration_number,
                course,
                academic_year
             FROM students
             WHERE student_id = ? AND is_active = 1",
            [$student_id],
            'i'
        );

        if (!$student) {
            throw new Exception('Student account not found');
        }

        $room_assignment = $db->getRow(
            "SELECT r.room_number, r.room_type, ra.allocation_date
             FROM room_allocations ra
             JOIN rooms r ON ra.room_id = r.room_id
             WHERE ra.student_id = ? AND ra.allocation_status = 'active'
             LIMIT 1",
            [$student_id],
            'i'
        );

        $payment_summary = $db->getRow(
            "SELECT
                COUNT(*) AS total_payments,
                SUM(CASE WHEN payment_status IN ('pending', 'overdue') THEN 1 ELSE 0 END) AS pending_payments
             FROM payments p
             JOIN room_allocations ra ON p.allocation_id = ra.allocation_id
             WHERE ra.student_id = ?",
            [$student_id],
            'i'
        );

        $complaint_summary = $db->getRow(
            "SELECT
                COUNT(*) AS total_complaints,
                SUM(CASE WHEN status IN ('open', 'in_progress') THEN 1 ELSE 0 END) AS open_complaints
             FROM complaints
             WHERE student_id = ?",
            [$student_id],
            'i'
        );

        $room_change_summary = $db->getRow(
            "SELECT
                COUNT(*) AS total_requests,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_requests
             FROM room_change_requests
             WHERE student_id = ?",
            [$student_id],
            'i'
        );
    } else {
        $students = $db->getRow("SELECT COUNT(*) as total FROM students WHERE is_active = 1");
        $total_students = $students['total'] ?? 0;

        $rooms = $db->getRow("SELECT COUNT(*) as total FROM rooms");
        $total_rooms = $rooms['total'] ?? 0;

        $available = $db->getRow("SELECT COUNT(*) as total FROM rooms WHERE status = 'available'");
        $available_rooms = $available['total'] ?? 0;

        $allocations = $db->getRow("SELECT COUNT(*) as total FROM room_allocations WHERE allocation_status = 'active'");
        $active_allocations = $allocations['total'] ?? 0;

        $payments = $db->getRow("SELECT COUNT(*) as total FROM payments WHERE payment_status IN ('pending', 'overdue')");
        $pending_payments = $payments['total'] ?? 0;

        $complaints = $db->getRow("SELECT COUNT(*) as total FROM complaints WHERE status IN ('open', 'in_progress')");
        $open_complaints = $complaints['total'] ?? 0;

        $room_change_requests = $db->getRow("SELECT COUNT(*) as total FROM room_change_requests WHERE status = 'pending'");
        $pending_room_changes = $room_change_requests['total'] ?? 0;

        $activities = $db->query(
            "SELECT action, entity_type, created_at
             FROM audit_logs
             ORDER BY created_at DESC
             LIMIT 10"
        );
    }
} catch (Exception $e) {
    error_log('Dashboard error: ' . $e->getMessage());
    $error = 'Error loading dashboard data';
}

include '../includes/header.php';
?>

    <div class="dashboard-header">
        <h1>Dashboard</h1>
        <p>
            Welcome, <?php echo SecurityHelper::sanitizeOutput($session->getUserFullName() ?: $session->getUserEmail()); ?>.
            <?php echo $is_student
                ? 'Track your room, payments, complaints, and requests from one place.'
                : 'Monitor hostel occupancy, financial status, complaints, and daily operations at a glance.'; ?>
        </p>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo SecurityHelper::sanitizeOutput($_GET['success']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo SecurityHelper::sanitizeOutput($error); ?>
        </div>
    <?php endif; ?>

    <?php if ($is_student): ?>
        <div class="row">
            <div class="col">
                <div class="widget">
                    <div class="widget-title">Registration Number</div>
                    <div class="widget-value"><?php echo SecurityHelper::sanitizeOutput($student['registration_number'] ?? 'N/A'); ?></div>
                </div>
            </div>

            <div class="col">
                <div class="widget widget-success">
                    <div class="widget-title">Assigned Room</div>
                    <div class="widget-value"><?php echo SecurityHelper::sanitizeOutput($room_assignment['room_number'] ?? 'Pending'); ?></div>
                </div>
            </div>

            <div class="col">
                <div class="widget widget-warning">
                    <div class="widget-title">Pending Payments</div>
                    <div class="widget-value"><?php echo (int)($payment_summary['pending_payments'] ?? 0); ?></div>
                </div>
            </div>

            <div class="col">
                <div class="widget widget-danger">
                    <div class="widget-title">Open Complaints</div>
                    <div class="widget-value"><?php echo (int)($complaint_summary['open_complaints'] ?? 0); ?></div>
                </div>
            </div>

            <div class="col">
                <div class="widget widget-info">
                    <div class="widget-title">Room Change Requests</div>
                    <div class="widget-value"><?php echo (int)($room_change_summary['pending_requests'] ?? 0); ?></div>
                </div>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="card">
                <div class="card-header">Student Overview</div>
                <div class="card-body">
                    <div class="dashboard-list">
                        <div class="dashboard-list-item">
                            <div>
                                <strong>Academic Profile</strong>
                                <span><?php echo SecurityHelper::sanitizeOutput($student['course'] ?? 'N/A'); ?>, <?php echo SecurityHelper::sanitizeOutput($student['academic_year'] ?? 'N/A'); ?></span>
                            </div>
                            <span class="dashboard-icon"><i class="fas fa-user-graduate"></i></span>
                        </div>

                        <div class="dashboard-list-item">
                            <div>
                                <strong>Room Assignment</strong>
                                <span>
                                    <?php echo SecurityHelper::sanitizeOutput($room_assignment['room_number'] ?? 'Pending allocation'); ?>
                                    <?php echo isset($room_assignment['room_type']) ? ' | ' . SecurityHelper::sanitizeOutput(ucfirst($room_assignment['room_type'])) : ''; ?>
                                </span>
                            </div>
                            <span class="dashboard-icon"><i class="fas fa-bed"></i></span>
                        </div>

                        <div class="dashboard-list-item">
                            <div>
                                <strong>Allocation Date</strong>
                                <span><?php echo !empty($room_assignment['allocation_date']) ? date('F d, Y', strtotime($room_assignment['allocation_date'])) : 'Not allocated yet'; ?></span>
                            </div>
                            <span class="dashboard-icon"><i class="fas fa-calendar-check"></i></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Account Snapshot</div>
                <div class="card-body">
                    <div class="dashboard-list">
                        <div class="dashboard-list-item">
                            <div>
                                <strong>Total Payments Recorded</strong>
                                <span><?php echo (int)($payment_summary['total_payments'] ?? 0); ?> entries on your account</span>
                            </div>
                            <span class="dashboard-icon"><i class="fas fa-credit-card"></i></span>
                        </div>

                        <div class="dashboard-list-item">
                            <div>
                                <strong>Total Complaints Recorded</strong>
                                <span><?php echo (int)($complaint_summary['total_complaints'] ?? 0); ?> complaints submitted</span>
                            </div>
                            <span class="dashboard-icon"><i class="fas fa-comment-dots"></i></span>
                        </div>

                        <div class="dashboard-list-item">
                            <div>
                                <strong>Room Change Requests</strong>
                                <span><?php echo (int)($room_change_summary['total_requests'] ?? 0); ?> total requests filed</span>
                            </div>
                            <span class="dashboard-icon"><i class="fas fa-exchange-alt"></i></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col">
                <div class="widget">
                    <div class="widget-title">Total Students</div>
                    <div class="widget-value"><?php echo $total_students; ?></div>
                </div>
            </div>

            <div class="col">
                <div class="widget widget-success">
                    <div class="widget-title">Available Rooms</div>
                    <div class="widget-value"><?php echo $available_rooms; ?> / <?php echo $total_rooms; ?></div>
                </div>
            </div>

            <div class="col">
                <div class="widget widget-warning">
                    <div class="widget-title">Active Allocations</div>
                    <div class="widget-value"><?php echo $active_allocations; ?></div>
                </div>
            </div>

            <div class="col">
                <div class="widget widget-danger">
                    <div class="widget-title">Pending Payments</div>
                    <div class="widget-value"><?php echo $pending_payments; ?></div>
                </div>
            </div>

            <div class="col">
                <div class="widget widget-warning">
                    <div class="widget-title">Open Complaints</div>
                    <div class="widget-value"><?php echo $open_complaints; ?></div>
                </div>
            </div>

            <div class="col">
                <div class="widget widget-info">
                    <div class="widget-title">Pending Room Changes</div>
                    <div class="widget-value"><?php echo $pending_room_changes; ?></div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($session->hasRole('admin')): ?>
        <div class="card">
            <div class="card-header">
                <i class="fas fa-history"></i> Recent Activity
            </div>
            <div class="card-body">
                <?php if (!empty($activities)): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Action</th>
                                    <th>Entity</th>
                                    <th>Date & Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($activities as $activity): ?>
                                    <tr>
                                        <td>
                                            <span class="badge badge-info">
                                                <?php echo SecurityHelper::sanitizeOutput($activity['action']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo SecurityHelper::sanitizeOutput($activity['entity_type'] ?? 'N/A'); ?></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($activity['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted">No recent activity</p>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">Quick Links</div>
        <div class="card-body">
            <div class="dashboard-actions">
                <?php if ($session->hasRole('admin')): ?>
                    <a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl('students.php')); ?>" class="quick-link">
                        <i class="fas fa-users"></i>
                        <strong>Manage Students</strong>
                        <span>Add, edit, and review student records.</span>
                    </a>

                    <a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl('rooms.php')); ?>" class="quick-link">
                        <i class="fas fa-door-open"></i>
                        <strong>Manage Rooms</strong>
                        <span>Update room inventory and availability.</span>
                    </a>

                    <a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl('allocations.php')); ?>" class="quick-link">
                        <i class="fas fa-clipboard-list"></i>
                        <strong>Room Allocations</strong>
                        <span>Assign residents and manage occupancy.</span>
                    </a>

                    <a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl('payments.php')); ?>" class="quick-link">
                        <i class="fas fa-credit-card"></i>
                        <strong>Manage Payments</strong>
                        <span>Record payments and resolve pending dues.</span>
                    </a>

                <?php endif; ?>

                <?php if ($session->hasAnyRole(['admin', 'staff'])): ?>
                    <a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl('reports.php')); ?>" class="quick-link">
                        <i class="fas fa-file-alt"></i>
                        <strong>Reports</strong>
                        <span>Generate exports and review audit logs.</span>
                    </a>
                <?php endif; ?>

                <a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl('my-room.php')); ?>" class="quick-link">
                    <i class="fas fa-bed"></i>
                    <strong>My Room</strong>
                    <span>Check current room assignment and details.</span>
                </a>

                <a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl('payments.php')); ?>" class="quick-link">
                    <i class="fas fa-wallet"></i>
                    <strong><?php echo $is_student ? 'My Payments' : 'Payments'; ?></strong>
                    <span><?php echo $is_student ? 'Review payment history and upload proof.' : 'View collection records and account status.'; ?></span>
                </a>

                <a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl('complaints.php')); ?>" class="quick-link">
                    <i class="fas fa-comment-dots"></i>
                    <strong><?php echo $is_student ? 'My Complaints' : 'Complaint Desk'; ?></strong>
                    <span><?php echo $is_student ? 'Submit and track complaint progress.' : 'Monitor open complaints and actions.'; ?></span>
                </a>

                <a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl('room-change-requests.php')); ?>" class="quick-link">
                    <i class="fas fa-exchange-alt"></i>
                    <strong><?php echo $is_student ? 'Room Change' : 'Room Change Desk'; ?></strong>
                    <span><?php echo $is_student ? 'Request room changes and review status.' : 'Review and process room transfer requests.'; ?></span>
                </a>

                <a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl('profile.php')); ?>" class="quick-link">
                    <i class="fas fa-user"></i>
                    <strong>My Profile</strong>
                    <span>View account information and session details.</span>
                </a>
            </div>
        </div>
    </div>

<?php include '../includes/footer.php'; ?>
