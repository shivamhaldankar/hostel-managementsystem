<?php
/**
 * Add Payment Action
 * Student payment submission is disabled; students can only view payments.
 */

require_once '../config/config.php';

if (!$session->validateSession() || !$session->hasRole('student')) {
    header('Location: ' . buildPortalUrl('../pages/' . portalLoginPage()));
    exit;
}

header('Location: ' . buildPortalUrl('../pages/payments.php', ['error' => 'Students can only view payment history. Please contact hostel staff/admin to record a payment.']));
exit;
?>
