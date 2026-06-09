<?php
/**
 * Upload Payment Proof Action
 * Student proof submission for an existing payment record
 */

require_once '../config/config.php';

if (!$session->validateSession() || !$session->hasRole('student')) {
    header('Location: ' . buildPortalUrl('../pages/' . portalLoginPage()));
    exit;
}

try {
    SecurityHelper::requirePostAction($session);

    if (empty($_POST['payment_id'])) {
        throw new Exception('Payment is required');
    }

    if (empty($_FILES['payment_proof']['name'])) {
        throw new Exception('Payment proof image is required');
    }

    $payment_id = (int)$_POST['payment_id'];
    $student_id = (int)$session->getUserId();
    $transaction_reference = trim($_POST['transaction_reference'] ?? '');

    $payment = $db->getRow(
        "SELECT
            p.payment_id,
            p.notes,
            p.proof_image_path
         FROM payments p
         JOIN room_allocations ra ON p.allocation_id = ra.allocation_id
         WHERE p.payment_id = ? AND ra.student_id = ?
         LIMIT 1",
        [$payment_id, $student_id],
        'ii'
    );

    if (!$payment) {
        throw new Exception('Payment not found');
    }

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
    $filename = 'payment-proof-student-' . $student_id . '-' . $payment_id . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $extension;
    $destination = $payment_upload_dir . '/' . $filename;

    if (!move_uploaded_file($_FILES['payment_proof']['tmp_name'], $destination)) {
        throw new Exception('Failed to upload payment proof image');
    }

    $proof_image_path = 'uploads/payment-proofs/' . $filename;
    $notes_parts = [];

    if (!empty($payment['notes'])) {
        $notes_parts[] = trim($payment['notes']);
    }

    if ($transaction_reference !== '') {
        $notes_parts[] = 'Student reference: ' . $transaction_reference;
    }

    $notes_parts[] = 'Payment proof uploaded by student on ' . date('Y-m-d H:i:s');
    $updated_notes = implode("\n", array_filter($notes_parts));

    $updated = $db->execute(
        "UPDATE payments
         SET proof_image_path = ?, notes = ?
         WHERE payment_id = ?",
        [$proof_image_path, $updated_notes, $payment_id],
        'ssi'
    );

    if ($updated === false) {
        throw new Exception('Failed to save payment proof');
    }

    header('Location: ' . buildPortalUrl('../pages/payments.php', ['success' => 'Payment proof uploaded successfully']));
    exit;
} catch (Exception $e) {
    $error = urlencode($e->getMessage());
    header('Location: ' . buildPortalUrl('../pages/payments.php', ['error' => $e->getMessage()]));
    exit;
}
?>
