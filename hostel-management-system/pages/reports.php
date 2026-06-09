<?php
/**
 * Reports Page
 * Generates operational reports and exposes audit logs for staff/admin users.
 */

require_once '../config/config.php';

$page_title = 'Reports';

if (!$session->validateSession() || !$session->hasAnyRole(['admin', 'staff'])) {
    header('Location: ' . buildPortalUrl(portalLoginPage()));
    exit;
}

$report_type = $_GET['report_type'] ?? 'occupancy';
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');
$status_filter = trim($_GET['status'] ?? '');

$allowed_report_types = ['occupancy', 'payments', 'complaints', 'audit_logs'];
$allowed_status_filters = [
    'payments' => ['paid', 'pending', 'overdue', 'cancelled'],
    'complaints' => ['open', 'in_progress', 'resolved', 'closed'],
    'audit_logs' => ['CREATE_STUDENT', 'UPDATE_STUDENT', 'DELETE_STUDENT', 'CREATE_ROOM', 'UPDATE_ROOM', 'DELETE_ROOM', 'CREATE_ALLOCATION', 'CHECKOUT_ALLOCATION', 'CREATE_PAYMENT', 'UPDATE_PAYMENT_STATUS', 'CREATE_COMPLAINT', 'UPDATE_COMPLAINT_STATUS']
];

if (!in_array($report_type, $allowed_report_types, true)) {
    $report_type = 'occupancy';
}

if ($date_from !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from)) {
    $date_from = date('Y-m-01');
}

if ($date_to !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to)) {
    $date_to = date('Y-m-d');
}

if (
    $status_filter !== '' &&
    isset($allowed_status_filters[$report_type]) &&
    !in_array($status_filter, $allowed_status_filters[$report_type], true)
) {
    $status_filter = '';
}

$summary = [];
$rows = [];
$error = null;

try {
    switch ($report_type) {
        case 'occupancy':
            $summary = $db->getRow(
                "SELECT
                    COUNT(*) AS total_rooms,
                    SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available_rooms,
                    SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END) AS occupied_rooms,
                    SUM(current_occupancy) AS total_occupancy,
                    SUM(capacity) AS total_capacity
                 FROM rooms"
            ) ?: [];

            $rows = $db->query(
                "SELECT
                    r.room_number,
                    r.floor_number,
                    r.room_type,
                    r.capacity,
                    r.current_occupancy,
                    r.status,
                    r.rent_amount,
                    COUNT(CASE WHEN ra.allocation_status = 'active' THEN 1 END) AS active_allocations
                 FROM rooms r
                 LEFT JOIN room_allocations ra ON r.room_id = ra.room_id
                 GROUP BY r.room_id, r.room_number, r.floor_number, r.room_type, r.capacity, r.current_occupancy, r.status, r.rent_amount
                 ORDER BY r.floor_number, r.room_number"
            ) ?: [];
            break;

        case 'payments':
            $payment_conditions = [];
            $payment_params = [];
            $payment_types = '';

            if ($date_from !== '') {
                $payment_conditions[] = 'p.payment_date >= ?';
                $payment_params[] = $date_from;
                $payment_types .= 's';
            }

            if ($date_to !== '') {
                $payment_conditions[] = 'p.payment_date <= ?';
                $payment_params[] = $date_to;
                $payment_types .= 's';
            }

            if ($status_filter !== '') {
                $payment_conditions[] = 'p.payment_status = ?';
                $payment_params[] = $status_filter;
                $payment_types .= 's';
            }

            $payment_where = $payment_conditions ? 'WHERE ' . implode(' AND ', $payment_conditions) : '';

            $summary = $db->getRow(
                "SELECT
                    COUNT(*) AS total_records,
                    SUM(CASE WHEN p.payment_status = 'paid' THEN p.amount_paid ELSE 0 END) AS total_paid_amount,
                    SUM(CASE WHEN p.payment_status = 'pending' THEN 1 ELSE 0 END) AS pending_records,
                    SUM(CASE WHEN p.payment_status = 'overdue' THEN 1 ELSE 0 END) AS overdue_records
                 FROM payments p
                 {$payment_where}",
                $payment_params,
                $payment_types
            ) ?: [];

            $rows = $db->query(
                "SELECT
                    p.payment_date,
                    p.payment_month,
                    p.amount_paid,
                    p.payment_status,
                    p.payment_method,
                    p.receipt_number,
                    s.registration_number,
                    CONCAT(s.first_name, ' ', s.last_name) AS student_name,
                    r.room_number
                 FROM payments p
                 JOIN room_allocations ra ON p.allocation_id = ra.allocation_id
                 JOIN students s ON ra.student_id = s.student_id
                 JOIN rooms r ON ra.room_id = r.room_id
                 {$payment_where}
                 ORDER BY p.payment_date DESC, p.payment_id DESC",
                $payment_params,
                $payment_types
            ) ?: [];
            break;

        case 'complaints':
            $complaint_conditions = [];
            $complaint_params = [];
            $complaint_types = '';

            if ($date_from !== '') {
                $complaint_conditions[] = 'c.created_at >= ?';
                $complaint_params[] = $date_from . ' 00:00:00';
                $complaint_types .= 's';
            }

            if ($date_to !== '') {
                $complaint_conditions[] = 'c.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
                $complaint_params[] = $date_to;
                $complaint_types .= 's';
            }

            if ($status_filter !== '') {
                $complaint_conditions[] = 'c.status = ?';
                $complaint_params[] = $status_filter;
                $complaint_types .= 's';
            }

            $complaint_where = $complaint_conditions ? 'WHERE ' . implode(' AND ', $complaint_conditions) : '';

            $summary = $db->getRow(
                "SELECT
                    COUNT(*) AS total_records,
                    SUM(CASE WHEN c.status IN ('open', 'in_progress') THEN 1 ELSE 0 END) AS active_records,
                    SUM(CASE WHEN c.status = 'resolved' THEN 1 ELSE 0 END) AS resolved_records,
                    SUM(CASE WHEN c.status = 'closed' THEN 1 ELSE 0 END) AS closed_records
                 FROM complaints c
                 {$complaint_where}",
                $complaint_params,
                $complaint_types
            ) ?: [];

            $rows = $db->query(
                "SELECT
                    c.created_at,
                    c.title,
                    c.category,
                    c.priority,
                    c.status,
                    CONCAT(s.first_name, ' ', s.last_name) AS student_name,
                    s.registration_number,
                    r.room_number
                 FROM complaints c
                 JOIN students s ON c.student_id = s.student_id
                 LEFT JOIN rooms r ON c.room_id = r.room_id
                 {$complaint_where}
                 ORDER BY c.created_at DESC, c.complaint_id DESC",
                $complaint_params,
                $complaint_types
            ) ?: [];
            break;

        case 'audit_logs':
            $audit_conditions = [];
            $audit_params = [];
            $audit_types = '';

            if ($date_from !== '') {
                $audit_conditions[] = 'al.created_at >= ?';
                $audit_params[] = $date_from . ' 00:00:00';
                $audit_types .= 's';
            }

            if ($date_to !== '') {
                $audit_conditions[] = 'al.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
                $audit_params[] = $date_to;
                $audit_types .= 's';
            }

            if ($status_filter !== '') {
                $audit_conditions[] = 'al.action = ?';
                $audit_params[] = $status_filter;
                $audit_types .= 's';
            }

            $audit_where = $audit_conditions ? 'WHERE ' . implode(' AND ', $audit_conditions) : '';

            $summary = $db->getRow(
                "SELECT
                    COUNT(*) AS total_records,
                    COUNT(DISTINCT action) AS distinct_actions,
                    COUNT(DISTINCT entity_type) AS entity_types
                 FROM audit_logs al
                 {$audit_where}",
                $audit_params,
                $audit_types
            ) ?: [];

            $rows = $db->query(
                "SELECT
                    al.created_at,
                    al.action,
                    al.entity_type,
                    al.entity_id,
                    al.ip_address,
                    u.full_name
                 FROM audit_logs al
                 LEFT JOIN users u ON al.user_id = u.user_id
                 {$audit_where}
                 ORDER BY al.created_at DESC, al.log_id DESC
                 LIMIT 250",
                $audit_params,
                $audit_types
            ) ?: [];
            break;
    }
} catch (Exception $e) {
    error_log('Reports page error: ' . $e->getMessage());
    $error = 'Error generating report';
}

include '../includes/header.php';
?>

    <div class="dashboard-header">
        <h1>Reports</h1>
        <p>Generate operational reports and review audit activity from one screen.</p>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <?php echo SecurityHelper::sanitizeOutput($_GET['success']); ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== null): ?>
        <div class="alert alert-danger">
            <?php echo SecurityHelper::sanitizeOutput($error); ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">Generate Report</div>
        <div class="card-body">
            <form method="GET" action="reports.php" class="form">
                <?php echo renderPortalField(); ?>
                <div class="row">
                    <div class="col">
                        <div class="form-group">
                            <label>Report Type</label>
                            <select name="report_type" class="form-select">
                                <option value="occupancy" <?php echo $report_type === 'occupancy' ? 'selected' : ''; ?>>Occupancy</option>
                                <option value="payments" <?php echo $report_type === 'payments' ? 'selected' : ''; ?>>Payments</option>
                                <option value="complaints" <?php echo $report_type === 'complaints' ? 'selected' : ''; ?>>Complaints</option>
                                <option value="audit_logs" <?php echo $report_type === 'audit_logs' ? 'selected' : ''; ?>>Audit Logs</option>
                            </select>
                        </div>
                    </div>

                    <div class="col">
                        <div class="form-group">
                            <label>Date From</label>
                            <input type="date" name="date_from" class="form-control" value="<?php echo SecurityHelper::sanitizeOutput($date_from); ?>">
                        </div>
                    </div>

                    <div class="col">
                        <div class="form-group">
                            <label>Date To</label>
                            <input type="date" name="date_to" class="form-control" value="<?php echo SecurityHelper::sanitizeOutput($date_to); ?>">
                        </div>
                    </div>

                    <div class="col">
                        <div class="form-group">
                            <label>Status / Action</label>
                            <input type="text" name="status" class="form-control" value="<?php echo SecurityHelper::sanitizeOutput($status_filter); ?>" placeholder="Optional filter">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-chart-bar"></i> Generate
                    </button>
                    <a
                        href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl('../actions/export_report.php', ['report_type' => $report_type, 'date_from' => $date_from, 'date_to' => $date_to, 'status' => $status_filter])); ?>"
                        class="btn btn-secondary"
                    >
                        <i class="fas fa-file-csv"></i> Export CSV
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="row">
        <?php foreach (reportSummaryCards($report_type, $summary) as $card): ?>
            <div class="col">
                <div class="widget <?php echo SecurityHelper::sanitizeOutput($card['class']); ?>">
                    <div class="widget-title"><?php echo SecurityHelper::sanitizeOutput($card['title']); ?></div>
                    <div class="widget-value"><?php echo SecurityHelper::sanitizeOutput($card['value']); ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <div class="card-header"><?php echo SecurityHelper::sanitizeOutput(reportHeading($report_type)); ?></div>
        <div class="card-body">
            <?php if (!empty($rows)): ?>
                <div class="table-responsive">
                    <?php renderReportTable($report_type, $rows); ?>
                </div>
            <?php else: ?>
                <p class="text-muted text-center">No records found for the selected filters.</p>
            <?php endif; ?>
        </div>
    </div>

<?php
function reportHeading($report_type) {
    switch ($report_type) {
        case 'payments':
            return 'Payment Report';
        case 'complaints':
            return 'Complaint Report';
        case 'audit_logs':
            return 'Audit Log Report';
        default:
            return 'Occupancy Report';
    }
}

function reportSummaryCards($report_type, $summary) {
    switch ($report_type) {
        case 'payments':
            return [
                ['title' => 'Records', 'value' => (string)(int)($summary['total_records'] ?? 0), 'class' => ''],
                ['title' => 'Total Paid', 'value' => number_format((float)($summary['total_paid_amount'] ?? 0), 2), 'class' => 'widget-success'],
                ['title' => 'Pending', 'value' => (string)(int)($summary['pending_records'] ?? 0), 'class' => 'widget-warning'],
                ['title' => 'Overdue', 'value' => (string)(int)($summary['overdue_records'] ?? 0), 'class' => 'widget-danger'],
            ];
        case 'complaints':
            return [
                ['title' => 'Records', 'value' => (string)(int)($summary['total_records'] ?? 0), 'class' => ''],
                ['title' => 'Active', 'value' => (string)(int)($summary['active_records'] ?? 0), 'class' => 'widget-warning'],
                ['title' => 'Resolved', 'value' => (string)(int)($summary['resolved_records'] ?? 0), 'class' => 'widget-success'],
                ['title' => 'Closed', 'value' => (string)(int)($summary['closed_records'] ?? 0), 'class' => 'widget-info'],
            ];
        case 'audit_logs':
            return [
                ['title' => 'Log Entries', 'value' => (string)(int)($summary['total_records'] ?? 0), 'class' => ''],
                ['title' => 'Actions', 'value' => (string)(int)($summary['distinct_actions'] ?? 0), 'class' => 'widget-info'],
                ['title' => 'Entity Types', 'value' => (string)(int)($summary['entity_types'] ?? 0), 'class' => 'widget-success'],
            ];
        default:
            return [
                ['title' => 'Rooms', 'value' => (string)(int)($summary['total_rooms'] ?? 0), 'class' => ''],
                ['title' => 'Available', 'value' => (string)(int)($summary['available_rooms'] ?? 0), 'class' => 'widget-success'],
                ['title' => 'Occupied', 'value' => (string)(int)($summary['occupied_rooms'] ?? 0), 'class' => 'widget-warning'],
                ['title' => 'Occupancy', 'value' => (string)(int)($summary['total_occupancy'] ?? 0) . ' / ' . (string)(int)($summary['total_capacity'] ?? 0), 'class' => 'widget-info'],
            ];
    }
}

function renderReportTable($report_type, $rows) {
    if ($report_type === 'payments') {
        echo '<table class="table"><thead><tr><th>Date</th><th>Month</th><th>Student</th><th>Registration</th><th>Room</th><th>Amount</th><th>Status</th><th>Method</th><th>Receipt</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            echo '<tr>';
            echo '<td>' . SecurityHelper::sanitizeOutput(date('M d, Y', strtotime($row['payment_date']))) . '</td>';
            echo '<td>' . SecurityHelper::sanitizeOutput($row['payment_month']) . '</td>';
            echo '<td>' . SecurityHelper::sanitizeOutput($row['student_name']) . '</td>';
            echo '<td>' . SecurityHelper::sanitizeOutput($row['registration_number']) . '</td>';
            echo '<td>' . SecurityHelper::sanitizeOutput($row['room_number']) . '</td>';
            echo '<td>Rs. ' . number_format((float)$row['amount_paid'], 2) . '</td>';
            echo '<td>' . SecurityHelper::sanitizeOutput(ucfirst($row['payment_status'])) . '</td>';
            echo '<td>' . SecurityHelper::sanitizeOutput(ucwords(str_replace('_', ' ', (string)$row['payment_method']))) . '</td>';
            echo '<td>' . SecurityHelper::sanitizeOutput($row['receipt_number'] ?: 'Pending') . '</td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
        return;
    }

    if ($report_type === 'complaints') {
        echo '<table class="table"><thead><tr><th>Date</th><th>Student</th><th>Registration</th><th>Room</th><th>Title</th><th>Category</th><th>Priority</th><th>Status</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            echo '<tr>';
            echo '<td>' . SecurityHelper::sanitizeOutput(date('M d, Y H:i', strtotime($row['created_at']))) . '</td>';
            echo '<td>' . SecurityHelper::sanitizeOutput($row['student_name']) . '</td>';
            echo '<td>' . SecurityHelper::sanitizeOutput($row['registration_number']) . '</td>';
            echo '<td>' . SecurityHelper::sanitizeOutput($row['room_number'] ?: 'Unassigned') . '</td>';
            echo '<td>' . SecurityHelper::sanitizeOutput($row['title']) . '</td>';
            echo '<td>' . SecurityHelper::sanitizeOutput(ucfirst($row['category'])) . '</td>';
            echo '<td>' . SecurityHelper::sanitizeOutput(ucfirst($row['priority'])) . '</td>';
            echo '<td>' . SecurityHelper::sanitizeOutput(ucwords(str_replace('_', ' ', $row['status']))) . '</td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
        return;
    }

    if ($report_type === 'audit_logs') {
        echo '<table class="table"><thead><tr><th>Date</th><th>User</th><th>Action</th><th>Entity</th><th>Entity ID</th><th>IP Address</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            echo '<tr>';
            echo '<td>' . SecurityHelper::sanitizeOutput(date('M d, Y H:i', strtotime($row['created_at']))) . '</td>';
            echo '<td>' . SecurityHelper::sanitizeOutput($row['full_name'] ?: 'System') . '</td>';
            echo '<td>' . SecurityHelper::sanitizeOutput($row['action']) . '</td>';
            echo '<td>' . SecurityHelper::sanitizeOutput($row['entity_type'] ?: 'N/A') . '</td>';
            echo '<td>' . SecurityHelper::sanitizeOutput((string)($row['entity_id'] ?? '')) . '</td>';
            echo '<td>' . SecurityHelper::sanitizeOutput($row['ip_address'] ?: 'N/A') . '</td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
        return;
    }

    echo '<table class="table"><thead><tr><th>Room</th><th>Floor</th><th>Type</th><th>Occupancy</th><th>Status</th><th>Rent</th><th>Active Allocations</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        echo '<td>' . SecurityHelper::sanitizeOutput($row['room_number']) . '</td>';
        echo '<td>' . SecurityHelper::sanitizeOutput((string)$row['floor_number']) . '</td>';
        echo '<td>' . SecurityHelper::sanitizeOutput(ucfirst($row['room_type'])) . '</td>';
        echo '<td>' . SecurityHelper::sanitizeOutput((string)$row['current_occupancy']) . ' / ' . SecurityHelper::sanitizeOutput((string)$row['capacity']) . '</td>';
        echo '<td>' . SecurityHelper::sanitizeOutput(ucfirst($row['status'])) . '</td>';
        echo '<td>Rs. ' . number_format((float)$row['rent_amount'], 2) . '</td>';
        echo '<td>' . SecurityHelper::sanitizeOutput((string)$row['active_allocations']) . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
}

include '../includes/footer.php';
?>
