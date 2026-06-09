<?php
/**
 * Index/Entry Point for Hostel Management System
 * Redirects authenticated users to the current portal dashboard and guests to the current portal login.
 */

require_once __DIR__ . '/config/config.php';

if ($session->validateSession()) {
    header('Location: ' . buildPortalUrl(APP_BASE_URL . '/pages/dashboard.php'));
    exit;
}

header('Location: ' . buildPortalUrl(APP_BASE_URL . '/pages/' . portalLoginPage()));
exit;
?>
