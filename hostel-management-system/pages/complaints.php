<?php
/**
 * Complaints Page
 * Student self-service complaint submission and staff/admin complaint management
 */

require_once '../config/config.php';

$page_title = 'Complaints';
$is_student = $session->hasRole('student');

if (!$session->validateSession()) {
    header('Location: ' . buildPortalUrl(portalLoginPage()));
    exit;
}

try {
    if ($is_student) {
        $student_id = $session->getUserId();

        $student = $db->getRow(
            "SELECT
                s.student_id,
                CONCAT(s.first_name, ' ', s.last_name) AS full_name,
                s.registration_number,
                r.room_number
             FROM students s
             LEFT JOIN room_allocations ra
                ON s.student_id = ra.student_id AND ra.allocation_status = 'active'
             LEFT JOIN rooms r ON ra.room_id = r.room_id
             WHERE s.student_id = ? AND s.is_active = 1
             LIMIT 1",
            [$student_id],
            'i'
        );

        if (!$student) {
            throw new Exception('Student account not found');
        }

        $complaints = $db->query(
            "SELECT
                c.complaint_id,
                c.title,
                c.category,
                c.description,
                c.priority,
                c.status,
                c.resolution_notes,
                c.resolved_at,
                c.created_at,
                r.room_number,
                assignee.full_name AS assigned_to_name
             FROM complaints c
             LEFT JOIN rooms r ON c.room_id = r.room_id
             LEFT JOIN users assignee ON c.assigned_to = assignee.user_id
             WHERE c.student_id = ?
             ORDER BY c.created_at DESC",
            [$student_id],
            'i'
        );

        $stats = $db->getRow(
            "SELECT
                COUNT(*) AS total_complaints,
                SUM(CASE WHEN status IN ('open', 'in_progress') THEN 1 ELSE 0 END) AS open_count,
                SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) AS resolved_count,
                SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) AS closed_count
             FROM complaints
             WHERE student_id = ?",
            [$student_id],
            'i'
        );
    } else {
        $complaints = $db->query(
            "SELECT
                c.complaint_id,
                c.title,
                c.category,
                c.description,
                c.priority,
                c.status,
                c.assigned_to,
                c.resolution_notes,
                c.resolved_at,
                c.created_at,
                s.student_id,
                s.registration_number,
                s.first_name,
                s.last_name,
                r.room_number,
                CASE
                    WHEN c.requested_by_type = 'student' THEN CONCAT(requester_student.first_name, ' ', requester_student.last_name)
                    ELSE requester.full_name
                END AS requested_by_name,
                assignee.full_name AS assigned_to_name
             FROM complaints c
             JOIN students s ON c.student_id = s.student_id AND s.is_active = 1
             LEFT JOIN rooms r ON c.room_id = r.room_id
             LEFT JOIN users requester ON c.requested_by = requester.user_id
             LEFT JOIN students requester_student ON c.requested_by_student_id = requester_student.student_id
             LEFT JOIN users assignee ON c.assigned_to = assignee.user_id
             ORDER BY
                CASE c.status
                    WHEN 'open' THEN 1
                    WHEN 'in_progress' THEN 2
                    WHEN 'resolved' THEN 3
                    ELSE 4
                END,
                c.created_at DESC"
        );

        $staff_members = [];
        if ($session->hasRole('admin')) {
            $staff_members = $db->query(
                "SELECT user_id, full_name, role FROM users WHERE is_active = 1 ORDER BY full_name"
            );
        }

        $stats = $db->getRow(
            "SELECT
                COUNT(*) AS total_complaints,
                SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) AS open_count,
                SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress_count,
                SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) AS resolved_count
             FROM complaints"
        );
    }
} catch (Exception $e) {
    error_log('Complaints page error: ' . $e->getMessage());
    $error = 'Error loading complaints data';
}

include '../includes/header.php';
?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1><?php echo $is_student ? 'My Complaints' : 'Complaints'; ?></h1>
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
        <div class="alert alert-danger">
            <?php echo SecurityHelper::sanitizeOutput($error); ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col">
            <div class="widget">
                <div class="widget-title">Total Complaints</div>
                <div class="widget-value"><?php echo (int)($stats['total_complaints'] ?? 0); ?></div>
            </div>
        </div>

        <div class="col">
            <div class="widget widget-danger">
                <div class="widget-title">Open</div>
                <div class="widget-value"><?php echo (int)($stats['open_count'] ?? 0); ?></div>
            </div>
        </div>

        <div class="col">
            <div class="widget widget-warning">
                <div class="widget-title"><?php echo $is_student ? 'Closed' : 'In Progress'; ?></div>
                <div class="widget-value"><?php echo (int)($is_student ? ($stats['closed_count'] ?? 0) : ($stats['in_progress_count'] ?? 0)); ?></div>
            </div>
        </div>

        <div class="col">
            <div class="widget widget-success">
                <div class="widget-title">Resolved</div>
                <div class="widget-value"><?php echo (int)($stats['resolved_count'] ?? 0); ?></div>
            </div>
        </div>
    </div>

    <?php if ($is_student): ?>
    <div class="row">
        <div class="col">
            <div class="card">
                <div class="card-header">Submit A Complaint</div>
                <div class="card-body">
                    <p class="text-muted">
                        Logged in as <?php echo SecurityHelper::sanitizeOutput($student['full_name']); ?>
                        (<?php echo SecurityHelper::sanitizeOutput($student['registration_number']); ?>)
                        <?php if (!empty($student['room_number'])): ?>
                            for room <?php echo SecurityHelper::sanitizeOutput($student['room_number']); ?>.
                        <?php endif; ?>
                    </p>

                    <form method="POST" action="../actions/add_complaint.php" class="form">
                        <?php echo renderPortalField(); ?>
                        <?php echo SecurityHelper::renderCsrfTokenField($session); ?>
                        <div class="row">
                            <div class="col">
                                <div class="form-group">
                                    <label>Title</label>
                                    <input type="text" name="title" class="form-control" maxlength="150" required>
                                </div>
                            </div>
                            <div class="col">
                                <div class="form-group">
                                    <label>Category</label>
                                    <select name="category" class="form-select" required>
                                        <option value="room">Room</option>
                                        <option value="cleanliness">Cleanliness</option>
                                        <option value="security">Security</option>
                                        <option value="food">Food</option>
                                        <option value="staff">Staff</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="5" required></textarea>
                        </div>

                        <div class="form-group">
                            <label>Priority</label>
                            <select name="priority" class="form-select" required>
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fas fa-paper-plane"></i> Submit Complaint
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header"><?php echo $is_student ? 'My Complaint History' : 'Complaint Register'; ?></div>
        <div class="card-body">
            <?php if (!empty($complaints)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <?php if (!$is_student): ?>
                                    <th>Student</th>
                                    <th>Room</th>
                                <?php endif; ?>
                                <th>Complaint</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <?php if (!$is_student): ?>
                                    <th>Raised By</th>
                                <?php endif; ?>
                                <th>Assigned To</th>
                                <th>Created</th>
                                <?php if ($session->hasRole('admin') && !$is_student): ?>
                                    <th>Actions</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($complaints as $complaint): ?>
                                <tr>
                                    <?php if (!$is_student): ?>
                                        <td>
                                            <strong><?php echo SecurityHelper::sanitizeOutput($complaint['first_name'] . ' ' . $complaint['last_name']); ?></strong><br>
                                            <small><?php echo SecurityHelper::sanitizeOutput($complaint['registration_number']); ?></small>
                                        </td>
                                        <td><?php echo SecurityHelper::sanitizeOutput($complaint['room_number'] ?? 'Unassigned'); ?></td>
                                    <?php endif; ?>
                                    <td>
                                        <strong><?php echo SecurityHelper::sanitizeOutput($complaint['title']); ?></strong><br>
                                        <small><?php echo SecurityHelper::sanitizeOutput(ucfirst($complaint['category'])); ?></small><br>
                                        <small><?php echo nl2br(SecurityHelper::sanitizeOutput($complaint['description'])); ?></small>
                                        <?php if (!empty($complaint['resolution_notes'])): ?>
                                            <div class="mt-1">
                                                <small><strong>Resolution:</strong> <?php echo nl2br(SecurityHelper::sanitizeOutput($complaint['resolution_notes'])); ?></small>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo complaintPriorityBadgeClass($complaint['priority']); ?>">
                                            <?php echo SecurityHelper::sanitizeOutput(ucfirst($complaint['priority'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo complaintStatusBadgeClass($complaint['status']); ?>">
                                            <?php echo SecurityHelper::sanitizeOutput(ucwords(str_replace('_', ' ', $complaint['status']))); ?>
                                        </span>
                                    </td>
                                    <?php if (!$is_student): ?>
                                        <td><?php echo SecurityHelper::sanitizeOutput($complaint['requested_by_name'] ?? 'Student'); ?></td>
                                    <?php endif; ?>
                                    <td><?php echo SecurityHelper::sanitizeOutput($complaint['assigned_to_name'] ?? 'Pending'); ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($complaint['created_at'])); ?></td>
                                    <?php if ($session->hasRole('admin') && !$is_student): ?>
                                        <td>
                                            <form method="POST" action="../actions/update_complaint_status.php" class="form">
                                                <?php echo renderPortalField(); ?>
                                                <?php echo SecurityHelper::renderCsrfTokenField($session); ?>
                                                <input type="hidden" name="complaint_id" value="<?php echo (int)$complaint['complaint_id']; ?>">
                                                <div class="form-group mb-1">
                                                    <select name="status" class="form-select" required>
                                                        <?php foreach (['open', 'in_progress', 'resolved', 'closed'] as $status): ?>
                                                            <option value="<?php echo $status; ?>" <?php echo $complaint['status'] === $status ? 'selected' : ''; ?>>
                                                                <?php echo SecurityHelper::sanitizeOutput(ucwords(str_replace('_', ' ', $status))); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="form-group mb-1">
                                                    <select name="priority" class="form-select" required>
                                                        <?php foreach (['low', 'medium', 'high', 'urgent'] as $priority): ?>
                                                            <option value="<?php echo $priority; ?>" <?php echo $complaint['priority'] === $priority ? 'selected' : ''; ?>>
                                                                <?php echo SecurityHelper::sanitizeOutput(ucfirst($priority)); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="form-group mb-1">
                                                    <select name="assigned_to" class="form-select">
                                                        <option value="">Unassigned</option>
                                                        <?php foreach ($staff_members as $staff): ?>
                                                            <option value="<?php echo (int)$staff['user_id']; ?>" <?php echo ((int)($complaint['assigned_to'] ?? 0) === (int)$staff['user_id']) ? 'selected' : ''; ?>>
                                                                <?php echo SecurityHelper::sanitizeOutput($staff['full_name'] . ' (' . ucfirst($staff['role']) . ')'); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="form-group mb-1">
                                                    <textarea name="resolution_notes" class="form-control" rows="3" placeholder="Resolution notes"><?php echo SecurityHelper::sanitizeOutput($complaint['resolution_notes']); ?></textarea>
                                                </div>
                                                <button type="submit" class="btn btn-sm btn-primary btn-block">
                                                    <i class="fas fa-save"></i> Update
                                                </button>
                                            </form>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted text-center"><?php echo $is_student ? 'You have not submitted any complaints yet.' : 'No complaints logged yet.'; ?></p>
            <?php endif; ?>
        </div>
    </div>

<?php
function complaintPriorityBadgeClass($priority) {
    switch ($priority) {
        case 'urgent':
        case 'high':
            return 'badge-danger';
        case 'medium':
            return 'badge-warning';
        default:
            return 'badge-info';
    }
}

function complaintStatusBadgeClass($status) {
    switch ($status) {
        case 'resolved':
            return 'badge-success';
        case 'in_progress':
            return 'badge-warning';
        case 'closed':
            return 'badge-info';
        default:
            return 'badge-danger';
    }
}

include '../includes/footer.php';
?>
