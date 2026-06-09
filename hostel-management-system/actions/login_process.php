<?php
/**
 * Login Process Action
 * Handles staff/admin authentication and session creation
 */

require_once '../config/config.php';
const LEGACY_DEFAULT_ADMIN_HASH = '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36DvhKm2';

try {
    SecurityHelper::requirePostAction($session);

    if (empty($_POST['login']) || empty($_POST['password'])) {
        throw new Exception('Email and password are required');
    }
    
    $login = trim($_POST['login']);
    $password = $_POST['password'];

    $email = SecurityHelper::sanitizeEmail($login);
    if ($email === false) {
        throw new Exception('Please enter a valid staff/admin email address');
    }

    SecurityHelper::enforceRateLimit('staff_login', $email);

    $result = $db->getRow(
        "SELECT user_id, email, password_hash, full_name, role, is_active
         FROM users
         WHERE email = ? AND is_active = 1",
        [$email],
        's'
    );

    if ($result === false && $db->getError()) {
        throw new Exception('Database error while checking admin account');
    }

    if ($result === false) {
        throw new Exception('Invalid staff/admin login credentials');
    }

    $password_matches = SecurityHelper::verifyPassword($password, $result['password_hash']);

    // Repair older installs that seeded the default admin with an invalid bcrypt hash.
    if (
        !$password_matches &&
        $result['email'] === DEFAULT_ADMIN_EMAIL &&
        $password === DEFAULT_ADMIN_PASSWORD &&
        $result['password_hash'] === LEGACY_DEFAULT_ADMIN_HASH
    ) {
        $new_hash = SecurityHelper::hashPassword(DEFAULT_ADMIN_PASSWORD);
        $updated = $db->execute(
            "UPDATE users SET password_hash = ? WHERE user_id = ?",
            [$new_hash, $result['user_id']],
            'si'
        );

        if ($updated === false) {
            throw new Exception('Database error while repairing admin account');
        }

        $result['password_hash'] = $new_hash;
        $password_matches = true;
    }

    if (!$password_matches) {
        SecurityHelper::registerRateLimitFailure('staff_login', $email);
        throw new Exception('Invalid staff/admin login credentials');
    }

    $result['auth_type'] = 'user';

    $session->createSession($result);
    $session->setPortalValue('force_password_change', (
        $result['email'] === DEFAULT_ADMIN_EMAIL &&
        $password === DEFAULT_ADMIN_PASSWORD
    ));

    SecurityHelper::logAudit($db, $result['user_id'], 'LOGIN_SUCCESS', 'user', $result['user_id']);
    
    $_SESSION['login_attempts'] = 0;
    SecurityHelper::clearRateLimit('staff_login', $email);
    if ($session->getPortalValue('force_password_change', false)) {
        header('Location: ' . buildPortalUrl('../pages/profile.php', ['error' => 'Change the default admin password before continuing.']));
        exit;
    }

    header('Location: ' . buildPortalUrl('../pages/dashboard.php'));
    exit;
    
} catch (Exception $e) {
    $error = urlencode($e->getMessage());
    header('Location: ' . buildPortalUrl('../pages/login.php', ['error' => $e->getMessage()]));
    exit;
}
?>
