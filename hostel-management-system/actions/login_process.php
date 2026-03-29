<?php
/**
 * Login Process Action
 * Handles authentication and session creation
 * Uses prepared statements to prevent SQL injection
 */

require_once '../config/config.php';

const DEFAULT_ADMIN_EMAIL = 'admin@hostel.com';
const DEFAULT_ADMIN_PASSWORD = 'Admin@123';
const LEGACY_DEFAULT_ADMIN_HASH = '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36DvhKm2';

try {
    // Validate required fields
    if (empty($_POST['login']) || empty($_POST['password'])) {
        throw new Exception('Email or registration number and password are required');
    }
    
    $login = trim($_POST['login']);
    $password = $_POST['password'];

    $email = SecurityHelper::sanitizeEmail($login);
    $result = false;
    $auth_type = 'user';

    if ($email !== false) {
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
    }

    if ($result !== false) {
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
            throw new Exception('Invalid login credentials');
        }
    } else {
        $result = $db->getRow(
            "SELECT
                student_id AS user_id,
                email,
                password_hash,
                CONCAT(first_name, ' ', last_name) AS full_name,
                'student' AS role,
                is_active
             FROM students
             WHERE (email = ? OR registration_number = ?) AND is_active = 1",
            [$login, $login],
            'ss'
        );

        if ($result === false && $db->getError()) {
            throw new Exception('Database error while checking student account');
        }

        if ($result === false || empty($result['password_hash'])) {
            throw new Exception('Invalid login credentials');
        }

        if (!SecurityHelper::verifyPassword($password, $result['password_hash'])) {
            throw new Exception('Invalid login credentials');
        }

        $auth_type = 'student';
    }

    $result['auth_type'] = $auth_type;

    // Create authenticated session
    $session->createSession($result);

    // Log successful login for staff/admin accounts only
    if ($auth_type === 'user') {
        SecurityHelper::logAudit($db, $result['user_id'], 'LOGIN_SUCCESS', 'user', $result['user_id']);
    }
    
    // Clear login attempts on successful login
    $_SESSION['login_attempts'] = 0;
    
    // Redirect to dashboard
    header('Location: ../pages/dashboard.php');
    exit;
    
} catch (Exception $e) {
    // Redirect back to login with error
    $error = urlencode($e->getMessage());
    header("Location: ../pages/login.php?error={$error}");
    exit;
}
?>
