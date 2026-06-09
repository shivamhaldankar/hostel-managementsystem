<?php
/**
 * Export Report Action
 * Exports report data as CSV for staff/admin users.
 */

require_once '../config/config.php';

if (!$session->validateSession() || !$session->hasAnyRole(['admin', 'staff'])) {
    header('Location: ' . buildPortalUrl('../pages/' . portalLoginPage()));
    exit;
}

$report_type = $_GET['report_type'] ?? 'occupancy';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$status_filter = trim($_GET['status'] ?? '');

$allowed_report_types = ['occupancy', 'payments', 'complaints', 'audit_logs'];

if (!in_array($report_type, $allowed_report_types, true)) {
    $report_type = 'occupancy';
}

try {
    $headers = [];
    $rows = [];

    switch ($report_type) {
        case 'payments':
            $conditions = [];
            $params = [];
            $types = '';

            if ($date_from !== '') {
                $conditions[] = 'p.payment_date >= ?';
                $params[] = $date_from;
                $types .= 's';
            }

            if ($date_to !== '') {
                $conditions[] = 'p.payment_date <= ?';
                $params[] = $date_to;
                $types .= 's';
            }

            if ($status_filter !== '') {
                $conditions[] = 'p.payment_status = ?';
                $params[] = $status_filter;
                $types .= 's';
            }

            $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
            $headers = ['Payment Date', 'Payment Month', 'Student', 'Registration Number', 'Room', 'Amount', 'Status', 'Method', 'Receipt Number'];
            $rows = $db->query(
                "SELECT
                    p.payment_date,
                    p.payment_month,
                    CONCAT(s.first_name, ' ', s.last_name) AS student_name,
                    s.registration_number,
                    r.room_number,
                    p.amount_paid,
                    p.payment_status,
                    p.payment_method,
                    p.receipt_number
                 FROM payments p
                 JOIN room_allocations ra ON p.allocation_id = ra.allocation_id
                 JOIN students s ON ra.student_id = s.student_id
                 JOIN rooms r ON ra.room_id = r.room_id
                 {$where}
                 ORDER BY p.payment_date DESC, p.payment_id DESC",
                $params,
                $types
            ) ?: [];
            break;

        case 'complaints':
            $conditions = [];
            $params = [];
            $types = '';

            if ($date_from !== '') {
                $conditions[] = 'c.created_at >= ?';
                $params[] = $date_from . ' 00:00:00';
                $types .= 's';
            }

            if ($date_to !== '') {
                $conditions[] = 'c.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
                $params[] = $date_to;
                $types .= 's';
            }

            if ($status_filter !== '') {
                $conditions[] = 'c.status = ?';
                $params[] = $status_filter;
                $types .= 's';
            }

            $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
            $headers = ['Created At', 'Student', 'Registration Number', 'Room', 'Title', 'Category', 'Priority', 'Status'];
            $rows = $db->query(
                "SELECT
                    c.created_at,
                    CONCAT(s.first_name, ' ', s.last_name) AS student_name,
                    s.registration_number,
                    r.room_number,
                    c.title,
                    c.category,
                    c.priority,
                    c.status
                 FROM complaints c
                 JOIN students s ON c.student_id = s.student_id
                 LEFT JOIN rooms r ON c.room_id = r.room_id
                 {$where}
                 ORDER BY c.created_at DESC, c.complaint_id DESC",
                $params,
                $types
            ) ?: [];
            break;

        case 'audit_logs':
            $conditions = [];
            $params = [];
            $types = '';

            if ($date_from !== '') {
                $conditions[] = 'al.created_at >= ?';
                $params[] = $date_from . ' 00:00:00';
                $types .= 's';
            }

            if ($date_to !== '') {
                $conditions[] = 'al.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
                $params[] = $date_to;
                $types .= 's';
            }

            if ($status_filter !== '') {
                $conditions[] = 'al.action = ?';
                $params[] = $status_filter;
                $types .= 's';
            }

            $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
            $headers = ['Created At', 'User', 'Action', 'Entity Type', 'Entity ID', 'IP Address'];
            $rows = $db->query(
                "SELECT
                    al.created_at,
                    u.full_name,
                    al.action,
                    al.entity_type,
                    al.entity_id,
                    al.ip_address
                 FROM audit_logs al
                 LEFT JOIN users u ON al.user_id = u.user_id
                 {$where}
                 ORDER BY al.created_at DESC, al.log_id DESC",
                $params,
                $types
            ) ?: [];
            break;

        default:
            $headers = ['Room Number', 'Floor', 'Room Type', 'Capacity', 'Current Occupancy', 'Status', 'Rent Amount'];
            $rows = $db->query(
                "SELECT
                    room_number,
                    floor_number,
                    room_type,
                    capacity,
                    current_occupancy,
                    status,
                    rent_amount
                 FROM rooms
                 ORDER BY floor_number, room_number"
            ) ?: [];
            break;
    }

    $filename = $report_type . '-report-' . date('Ymd-His') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    fputcsv($output, $headers);

    foreach ($rows as $row) {
        fputcsv($output, array_values($row));
    }

    fclose($output);
    exit;
} catch (Exception $e) {
    error_log('Export report error: ' . $e->getMessage());
    header('Location: ' . buildPortalUrl('../pages/reports.php', ['error' => 'Failed to export report']));
    exit;
}
?>
