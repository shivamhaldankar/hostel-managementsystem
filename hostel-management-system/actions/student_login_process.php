<?php
/**
 * Student Login Process Action
 * Handles student-only authentication and session creation.
 */

require_once '../config/config.php';

try {
    SecurityHelper::requirePostAction($session);

    if (empty($_POST['login']) || empty($_POST['password'])) {
        throw new Exception('Email or registration number and password are required');
    }

    $login = trim($_POST['login']);
    $password = $_POST['password'];

    SecurityHelper::enforceRateLimit('student_login', $login);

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
        SecurityHelper::registerRateLimitFailure('student_login', $login);
        throw new Exception('Invalid student sign-in credentials');
    }

    if (!SecurityHelper::verifyPassword($password, $result['password_hash'])) {
        SecurityHelper::registerRateLimitFailure('student_login', $login);
        throw new Exception('Invalid student sign-in credentials');
    }

    $result['auth_type'] = 'student';
    $session->createSession($result);
    $_SESSION['login_attempts'] = 0;
    SecurityHelper::clearRateLimit('student_login', $login);

    header('Location: ' . buildPortalUrl('../pages/dashboard.php'));
    exit;
} catch (Exception $e) {
    header('Location: ' . buildPortalUrl('../pages/student-login.php', ['error' => $e->getMessage()]));
    exit;
}
?>
