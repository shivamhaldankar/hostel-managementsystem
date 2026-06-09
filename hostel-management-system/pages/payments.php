<?php
/**
 * Payments Page
 * Staff/admin payment history and student payment overview
 */

require_once '../config/config.php';

$page_title = 'Payments';
$is_student = $session->hasRole('student');

if (!$session->validateSession()) {
    header('Location: ' . buildPortalUrl(portalLoginPage()));
    exit;
}

try {
    if ($is_student) {
        $student_id = $session->getUserId();

        $allocation = $db->getRow(
            "SELECT
                ra.allocation_id,
                ra.monthly_rent,
                ra.allocation_date,
                r.room_number,
                r.room_type
             FROM room_allocations ra
             JOIN rooms r ON ra.room_id = r.room_id
             WHERE ra.student_id = ? AND ra.allocation_status = 'active'
             LIMIT 1",
            [$student_id],
            'i'
        );

        $payments = $db->query(
            "SELECT
                p.payment_id,
                p.payment_date,
                p.amount_paid,
                p.payment_month,
                p.payment_status,
                p.payment_method,
                p.receipt_number,
                p.proof_image_path,
                p.notes
             FROM payments p
             JOIN room_allocations ra ON p.allocation_id = ra.allocation_id
             WHERE ra.student_id = ?
             ORDER BY p.payment_date DESC, p.payment_id DESC",
            [$student_id],
            'i'
        );

        $stats = $db->getRow(
            "SELECT
                COUNT(*) AS total_payments,
                SUM(CASE WHEN p.payment_status = 'paid' THEN 1 ELSE 0 END) AS paid_count,
                SUM(CASE WHEN p.payment_status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
                SUM(CASE WHEN p.payment_status = 'overdue' THEN 1 ELSE 0 END) AS overdue_count,
                SUM(CASE WHEN p.payment_status = 'paid' THEN p.amount_paid ELSE 0 END) AS total_collected
             FROM payments p
             JOIN room_allocations ra ON p.allocation_id = ra.allocation_id
             WHERE ra.student_id = ?",
            [$student_id],
            'i'
        );

    } else {
        $allocations = $db->query(
            "SELECT
                ra.allocation_id,
                s.first_name,
                s.last_name,
                s.registration_number,
                r.room_number,
                ra.monthly_rent
             FROM room_allocations ra
             JOIN students s ON ra.student_id = s.student_id AND s.is_active = 1
             JOIN rooms r ON ra.room_id = r.room_id
             WHERE ra.allocation_status = 'active'
             ORDER BY s.first_name, s.last_name"
        );

        $payments = $db->query(
            "SELECT
                p.payment_id,
                p.payment_date,
                p.amount_paid,
                p.payment_status,
                p.payment_month,
                p.payment_method,
                p.receipt_number,
                p.proof_image_path,
                p.notes,
                s.first_name,
                s.last_name,
                s.registration_number,
                r.room_number,
                ra.allocation_id
             FROM payments p
             JOIN room_allocations ra ON p.allocation_id = ra.allocation_id
             JOIN students s ON ra.student_id = s.student_id AND s.is_active = 1
             JOIN rooms r ON ra.room_id = r.room_id
             ORDER BY p.payment_date DESC"
        );

        $stats = $db->getRow(
            "SELECT
                COUNT(*) as total,
                SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) as paid_count,
                SUM(CASE WHEN payment_status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN payment_status = 'overdue' THEN 1 ELSE 0 END) as overdue_count,
                SUM(CASE WHEN payment_status = 'paid' THEN amount_paid ELSE 0 END) as total_collected
             FROM payments"
        );

        $default_payment_month = date('Y-m');
        $default_payment_date = date('Y-m-d');
    }
} catch (Exception $e) {
    error_log('Payments error: ' . $e->getMessage());
    $error = 'Error loading payments';
}

include '../includes/header.php';
?>

    <h1><?php echo $is_student ? 'My Payments' : 'Payment History'; ?></h1>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <?php echo SecurityHelper::sanitizeOutput($_GET['success']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo SecurityHelper::sanitizeOutput($error); ?></div>
    <?php endif; ?>

    <?php if (!$is_student): ?>
        <div class="alert alert-info">
            Recorded payment history is available here for both admin and staff accounts.
        </div>
    <?php else: ?>
        <div class="alert alert-info">
            Students can view payment history and upload payment proof for recorded payments.
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col">
            <div class="widget">
                <div class="widget-title"><?php echo $is_student ? 'Payments Recorded' : 'Total Collected'; ?></div>
                <div class="widget-value"><?php echo $is_student ? (int)($stats['total_payments'] ?? 0) : number_format((float)($stats['total_collected'] ?? 0), 2); ?></div>
            </div>
        </div>

        <div class="col">
            <div class="widget widget-success">
                <div class="widget-title">Paid</div>
                <div class="widget-value"><?php echo (int)($stats['paid_count'] ?? 0); ?></div>
            </div>
        </div>

        <div class="col">
            <div class="widget widget-warning">
                <div class="widget-title">Pending</div>
                <div class="widget-value"><?php echo (int)($stats['pending_count'] ?? 0); ?></div>
            </div>
        </div>

        <div class="col">
            <div class="widget widget-danger">
                <div class="widget-title">Overdue</div>
                <div class="widget-value"><?php echo (int)($stats['overdue_count'] ?? 0); ?></div>
            </div>
        </div>
    </div>

    <?php if ($is_student): ?>
    <div class="card">
        <div class="card-header">Current Allocation</div>
        <div class="card-body">
            <?php if (!empty($allocation)): ?>
                <p><strong>Room:</strong> <?php echo SecurityHelper::sanitizeOutput($allocation['room_number']); ?></p>
                <p><strong>Room Type:</strong> <?php echo SecurityHelper::sanitizeOutput(ucfirst($allocation['room_type'])); ?></p>
                <p><strong>Monthly Rent:</strong> Rs. <?php echo number_format((float)$allocation['monthly_rent'], 2); ?></p>
                <p><strong>Allocation Date:</strong> <?php echo date('M d, Y', strtotime($allocation['allocation_date'])); ?></p>
                <p class="text-muted">Students can view payment history here. Payment entries are managed by hostel staff/admin.</p>
            <?php else: ?>
                <p class="text-muted">No active room allocation found yet.</p>
            <?php endif; ?>
        </div>
    </div>
    <?php else: ?>
    <div class="card">
        <div class="card-header">Add Payment History</div>
        <div class="card-body">
            <form method="POST" action="../actions/add_payment_record.php" class="form" enctype="multipart/form-data">
                <?php echo renderPortalField(); ?>
                <?php echo SecurityHelper::renderCsrfTokenField($session); ?>
                <div class="row">
                    <div class="col">
                        <div class="form-group">
                            <label>Student Allocation</label>
                            <select name="allocation_id" class="form-select" required>
                                <option value="">Select student</option>
                                <?php foreach ($allocations as $allocation_option): ?>
                                    <option value="<?php echo (int)$allocation_option['allocation_id']; ?>">
                                        <?php echo SecurityHelper::sanitizeOutput($allocation_option['first_name'] . ' ' . $allocation_option['last_name'] . ' (' . $allocation_option['registration_number'] . ') - Room ' . $allocation_option['room_number']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col">
                        <div class="form-group">
                            <label>Payment Month</label>
                            <input type="month" name="payment_month" class="form-control" value="<?php echo SecurityHelper::sanitizeOutput($default_payment_month); ?>" required>
                        </div>
                    </div>
                    <div class="col">
                        <div class="form-group">
                            <label>Payment Date</label>
                            <input type="date" name="payment_date" class="form-control" value="<?php echo SecurityHelper::sanitizeOutput($default_payment_date); ?>" required>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col">
                        <div class="form-group">
                            <label>Amount</label>
                            <input type="number" name="amount_paid" class="form-control" min="1" step="0.01" required>
                        </div>
                    </div>
                    <div class="col">
                        <div class="form-group">
                            <label>Payment Method</label>
                            <select name="payment_method" class="form-select" required>
                                <option value="upi">UPI</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="card">Card</option>
                                <option value="cash">Cash</option>
                            </select>
                        </div>
                    </div>
                    <div class="col">
                        <div class="form-group">
                            <label>Status</label>
                            <select name="payment_status" class="form-select" required>
                                <option value="paid">Paid</option>
                                <option value="pending">Pending</option>
                                <option value="overdue">Overdue</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col">
                        <div class="form-group">
                            <label>Receipt / Reference</label>
                            <input type="text" name="transaction_reference" class="form-control" maxlength="50">
                        </div>
                    </div>
                    <div class="col">
                        <div class="form-group">
                            <label>Payment Screenshot</label>
                            <input type="file" name="payment_proof" class="form-control" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" class="form-control" rows="3"></textarea>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-plus"></i> Add Payment History
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header"><?php echo $is_student ? 'Payment History' : 'Recorded Payment History'; ?></div>
        <div class="card-body">
            <?php if (!empty($payments)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <?php if (!$is_student): ?>
                                    <th>Student</th>
                                    <th>Room</th>
                                <?php endif; ?>
                                <th>Month</th>
                                <th>Amount</th>
                                <th>Payment Date</th>
                                <th>Status</th>
                                <th>Method</th>
                                <th>Receipt</th>
                                <th>Proof</th>
                                <?php if ($is_student): ?>
                                    <th>Upload Proof</th>
                                <?php endif; ?>
                                <?php if (!$is_student): ?>
                                    <th>Actions</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                            <tr>
                                <?php if (!$is_student): ?>
                                    <td>
                                        <?php echo SecurityHelper::sanitizeOutput($payment['first_name'] . ' ' . $payment['last_name']); ?><br>
                                        <small><?php echo SecurityHelper::sanitizeOutput($payment['registration_number']); ?></small>
                                    </td>
                                    <td><?php echo SecurityHelper::sanitizeOutput($payment['room_number']); ?></td>
                                <?php endif; ?>
                                <td><?php echo SecurityHelper::sanitizeOutput($payment['payment_month']); ?></td>
                                <td>Rs. <?php echo number_format((float)$payment['amount_paid'], 2); ?></td>
                                <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                <td>
                                    <span class="badge <?php echo paymentStatusBadgeClass($payment['payment_status']); ?>">
                                        <?php echo SecurityHelper::sanitizeOutput(ucfirst($payment['payment_status'])); ?>
                                    </span>
                                </td>
                                <td><?php echo SecurityHelper::sanitizeOutput(formatPaymentMethod($payment['payment_method'] ?: '')); ?></td>
                                <td><?php echo SecurityHelper::sanitizeOutput($payment['receipt_number'] ?: 'Pending'); ?></td>
                                <td>
                                    <?php if (!empty($payment['proof_image_path'])): ?>
                                        <a href="/SOFTWARE/hostel-management-system/<?php echo SecurityHelper::sanitizeOutput($payment['proof_image_path']); ?>" target="_blank" rel="noopener noreferrer">View Image</a>
                                    <?php else: ?>
                                        <span class="text-muted">No image</span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($is_student): ?>
                                    <td>
                                        <form method="POST" action="../actions/upload_payment_proof.php" class="form" enctype="multipart/form-data">
                                            <?php echo renderPortalField(); ?>
                                            <?php echo SecurityHelper::renderCsrfTokenField($session); ?>
                                            <input type="hidden" name="payment_id" value="<?php echo (int)$payment['payment_id']; ?>">
                                            <div class="form-group mb-1">
                                                <input type="text" name="transaction_reference" class="form-control" maxlength="50" placeholder="Reference (optional)">
                                            </div>
                                            <div class="form-group mb-1">
                                                <input type="file" name="payment_proof" class="form-control" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-secondary btn-block">Upload Proof</button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                                <?php if (!$is_student): ?>
                                    <td>
                                        <form method="POST" action="../actions/update_payment_status.php" class="form">
                                            <?php echo renderPortalField(); ?>
                                            <?php echo SecurityHelper::renderCsrfTokenField($session); ?>
                                            <input type="hidden" name="payment_id" value="<?php echo (int)$payment['payment_id']; ?>">
                                            <div class="form-group mb-1">
                                                <select name="payment_status" class="form-select" required>
                                                    <?php foreach (['paid', 'pending', 'overdue', 'cancelled'] as $status): ?>
                                                        <option value="<?php echo $status; ?>" <?php echo $payment['payment_status'] === $status ? 'selected' : ''; ?>>
                                                            <?php echo SecurityHelper::sanitizeOutput(ucfirst($status)); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="form-group mb-1">
                                                <textarea name="notes" class="form-control" rows="2" placeholder="Notes"><?php echo SecurityHelper::sanitizeOutput($payment['notes'] ?? ''); ?></textarea>
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-primary btn-block">Update</button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                            <?php if (!empty($payment['notes'])): ?>
                            <tr>
                                <td colspan="<?php echo $is_student ? '9' : '10'; ?>">
                                    <small><strong>Notes:</strong> <?php echo SecurityHelper::sanitizeOutput($payment['notes']); ?></small>
                                </td>
                            </tr>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted text-center"><?php echo $is_student ? 'No payment records have been posted to your account yet.' : 'No payment records found.'; ?></p>
            <?php endif; ?>
        </div>
    </div>

<?php
function paymentStatusBadgeClass($status) {
    switch ($status) {
        case 'paid':
            return 'badge-success';
        case 'pending':
            return 'badge-warning';
        case 'overdue':
            return 'badge-danger';
        default:
            return 'badge-info';
    }
}

function formatPaymentMethod($method) {
    if ($method === '') {
        return 'Not recorded';
    }

    return ucwords(str_replace('_', ' ', $method));
}

include '../includes/footer.php';
?>
