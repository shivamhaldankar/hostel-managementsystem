<?php
/**
 * Update Payment Status Action
 * Staff/admin payment review workflow
 */

require_once '../config/config.php';

if (!$session->validateSession() || !$session->hasAnyRole(['admin', 'staff'])) {
    header('Location: ' . buildPortalUrl('../pages/' . portalLoginPage()));
    exit;
}

try {
    SecurityHelper::requirePostAction($session);

    if (empty($_POST['payment_id']) || empty($_POST['payment_status'])) {
        throw new Exception('Payment and status are required');
    }

    $payment_id = (int)$_POST['payment_id'];
    $payment_status = SecurityHelper::sanitizeString($_POST['payment_status']);
    $notes = trim($_POST['notes'] ?? '');

    $valid_statuses = ['paid', 'pending', 'overdue', 'cancelled'];
    if (!in_array($payment_status, $valid_statuses, true)) {
        throw new Exception('Invalid payment status');
    }

    $payment = $db->getRow(
        "SELECT payment_id, payment_status, notes FROM payments WHERE payment_id = ?",
        [$payment_id],
        'i'
    );

    if (!$payment) {
        throw new Exception('Payment not found');
    }

    $updated = $db->execute(
        "UPDATE payments
         SET payment_status = ?, notes = ?
         WHERE payment_id = ?",
        [$payment_status, $notes !== '' ? $notes : null, $payment_id],
        'ssi'
    );

    if ($updated === false) {
        throw new Exception('Failed to update payment status');
    }

    header('Location: ' . buildPortalUrl('../pages/payments.php', ['success' => 'Payment status updated successfully']));
    exit;
} catch (Exception $e) {
    $error = urlencode($e->getMessage());
    header('Location: ' . buildPortalUrl('../pages/payments.php', ['error' => $e->getMessage()]));
    exit;
}
?>
