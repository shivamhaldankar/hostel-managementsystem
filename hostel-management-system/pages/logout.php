<?php
/**
 * Logout Page
 * Destroys session and logs out user
 */

require_once '../config/config.php';

// Log logout action
if ($session->validateSession()) {
    SecurityHelper::logAudit(
        $db,
        $session->getUserId(),
        'LOGOUT',
        'user',
        $session->getUserId()
    );
}

// Destroy session
$session->destroySession();

// Redirect to login
header('Location: ' . buildPortalUrl(portalLoginPage(), ['success' => 'Logged out successfully']));
exit;
?>
