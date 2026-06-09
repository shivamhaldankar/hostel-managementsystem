<?php
/**
 * Add Payment Record Action
 * Staff/admin payment history entry
 */

require_once '../config/config.php';

if (!$session->validateSession() || !$session->hasAnyRole(['admin', 'staff'])) {
    header('Location: ' . buildPortalUrl('../pages/' . portalLoginPage()));
    exit;
}

try {
    SecurityHelper::requirePostAction($session);

    $required_fields = ['allocation_id', 'payment_month', 'amount_paid', 'payment_method', 'payment_date', 'payment_status'];

    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            throw new Exception(ucfirst(str_replace('_', ' ', $field)) . ' is required');
        }
    }

    $allocation_id = (int)$_POST['allocation_id'];
    $payment_month = trim($_POST['payment_month']);
    $amount_paid = (float)$_POST['amount_paid'];
    $payment_method = SecurityHelper::sanitizeString($_POST['payment_method']);
    $payment_date = trim($_POST['payment_date']);
    $payment_status = SecurityHelper::sanitizeString($_POST['payment_status']);
    $transaction_reference = trim($_POST['transaction_reference'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $proof_image_path = null;

    if ($allocation_id <= 0) {
        throw new Exception('Invalid allocation selected');
    }

    $valid_methods = ['upi', 'bank_transfer', 'card', 'cash'];
    if (!in_array($payment_method, $valid_methods, true)) {
        throw new Exception('Invalid payment method');
    }

    $valid_statuses = ['paid', 'pending', 'overdue', 'cancelled'];
    if (!in_array($payment_status, $valid_statuses, true)) {
        throw new Exception('Invalid payment status');
    }

    if (!preg_match('/^\d{4}-\d{2}$/', $payment_month)) {
        throw new Exception('Payment month must be in YYYY-MM format');
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $payment_date)) {
        throw new Exception('Invalid payment date');
    }

    if ($amount_paid <= 0) {
        throw new Exception('Amount must be greater than zero');
    }

    $allocation = $db->getRow(
        "SELECT allocation_id FROM room_allocations WHERE allocation_id = ? LIMIT 1",
        [$allocation_id],
        'i'
    );

    if (!$allocation) {
        throw new Exception('Allocation not found');
    }

    if (!empty($_FILES['payment_proof']['name'])) {
        $validation = SecurityHelper::validateFileUpload(
            $_FILES['payment_proof'],
            ['jpg', 'jpeg', 'png'],
            MAX_UPLOAD_SIZE
        );

        if (!$validation['valid']) {
            throw new Exception($validation['message']);
        }

        $payment_upload_dir = UPLOAD_DIR . '/payment-proofs';
        if (!is_dir($payment_upload_dir) && !mkdir($payment_upload_dir, 0755, true)) {
            throw new Exception('Failed to create payment proof directory');
        }

        $extension = strtolower(pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION));
        $filename = 'payment-proof-admin-' . $allocation_id . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $extension;
        $destination = $payment_upload_dir . '/' . $filename;

        if (!move_uploaded_file($_FILES['payment_proof']['tmp_name'], $destination)) {
            throw new Exception('Failed to upload payment proof image');
        }

        $proof_image_path = 'uploads/payment-proofs/' . $filename;
    }

    $receipt_number = $transaction_reference !== '' ? $transaction_reference : null;
    $created = $db->execute(
        "INSERT INTO payments (
            allocation_id,
            payment_date,
            amount_paid,
            payment_month,
            payment_status,
            payment_method,
            receipt_number,
            proof_image_path,
            notes
         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [
            $allocation_id,
            $payment_date,
            $amount_paid,
            $payment_month,
            $payment_status,
            $payment_method,
            $receipt_number,
            $proof_image_path,
            $notes !== '' ? $notes : null
        ],
        'isdssssss'
    );

    if ($created === false) {
        throw new Exception('Failed to add payment history');
    }

    header('Location: ' . buildPortalUrl('../pages/payments.php', ['success' => 'Payment history recorded successfully']));
    exit;
} catch (Exception $e) {
    $error = urlencode($e->getMessage());
    header('Location: ' . buildPortalUrl('../pages/payments.php', ['error' => $e->getMessage()]));
    exit;
}
?>
