<?php
/**
 * Start UPI Payment Action
 * Student payment initiation is disabled; students can only view payments.
 */

require_once '../config/config.php';

if (!$session->validateSession() || !$session->hasRole('student')) {
    header('Location: ../pages/login.php');
    exit;
}

header('Location: ../pages/payments.php?error=' . urlencode('Students can only view payment history. Please contact hostel staff/admin to process a payment.'));
exit;
?>
