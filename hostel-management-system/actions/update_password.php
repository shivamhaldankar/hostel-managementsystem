<?php
/**
 * Update Password Action
 * Handles password changes for authenticated staff/admin and student accounts.
 */

require_once '../config/config.php';

if (!$session->validateSession()) {
    header('Location: ' . buildPortalUrl('../pages/' . portalLoginPage()));
    exit;
}

try {
    SecurityHelper::requirePostAction($session);

    if (
        empty($_POST['current_password']) ||
        empty($_POST['new_password']) ||
        empty($_POST['confirm_password'])
    ) {
        throw new Exception('All password fields are required');
    }

    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password !== $confirm_password) {
        throw new Exception('New password and confirm password do not match');
    }

    $password_check = SecurityHelper::validatePasswordStrength($new_password);
    if (!$password_check['valid']) {
        throw new Exception($password_check['message']);
    }

    if ($current_password === $new_password) {
        throw new Exception('New password must be different from the current password');
    }

    $user_id = (int)$session->getUserId();
    $is_student = $session->hasRole('student');

    if ($is_student) {
        $account = $db->getRow(
            "SELECT student_id, password_hash FROM students WHERE student_id = ? AND is_active = 1",
            [$user_id],
            'i'
        );
    } else {
        $account = $db->getRow(
            "SELECT user_id, password_hash FROM users WHERE user_id = ? AND is_active = 1",
            [$user_id],
            'i'
        );
    }

    if (!$account) {
        throw new Exception('Account not found');
    }

    if (!SecurityHelper::verifyPassword($current_password, $account['password_hash'])) {
        throw new Exception('Current password is incorrect');
    }

    $new_hash = SecurityHelper::hashPassword($new_password);

    if ($is_student) {
        $updated = $db->execute(
            "UPDATE students SET password_hash = ? WHERE student_id = ?",
            [$new_hash, $user_id],
            'si'
        );
    } else {
        $updated = $db->execute(
            "UPDATE users SET password_hash = ? WHERE user_id = ?",
            [$new_hash, $user_id],
            'si'
        );
    }

    if ($updated === false) {
        throw new Exception('Failed to update password');
    }

    if (!$is_student) {
        SecurityHelper::logAudit($db, $user_id, 'PASSWORD_CHANGE', 'user', $user_id);
        $session->setPortalValue('force_password_change', false);
    }

    header('Location: ' . buildPortalUrl('../pages/profile.php', ['success' => 'Password updated successfully']));
    exit;
} catch (Exception $e) {
    header('Location: ' . buildPortalUrl('../pages/profile.php', ['error' => $e->getMessage()]));
    exit;
}
?>
