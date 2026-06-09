<?php
/**
 * Student Login Page
 * Dedicated sign-in experience for student accounts
 */

require_once '../config/config.php';

if ($session->validateSession()) {
    header('Location: ' . buildPortalUrl('dashboard.php'));
    exit;
}

$page_title = 'Student Sign In';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Sign In - Hostel Management System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="login-container student-login-theme">
        <div class="student-login-layout">
            <div class="student-login-panel">
                <span class="student-login-kicker">Student Portal</span>
                <h1>Sign in to your hostel account</h1>
                <p class="student-login-copy">
                    Use your registered email address or registration number. If this is your first login,
                    your temporary password is your registration number followed by <strong>@123</strong>.
                </p>

                <div class="student-login-note">
                    <h2>First-time access</h2>
                    <p>Example: if your registration number is <strong>REG2026-015</strong>, your first password is <strong>REG2026-015@123</strong>.</p>
                </div>

                <div class="student-login-note">
                    <h2>Need help?</h2>
                    <p>Contact hostel staff if your student record has not been created yet or if your email is incorrect.</p>
                </div>
            </div>

            <div class="login-box student-login-box">
                <div class="login-title">
                    <h1>Student Sign In</h1>
                    <p>Hostel Management System</p>
                </div>

                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($_GET['error']); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="../actions/student_login_process.php" class="login-form">
                    <?php echo renderPortalField(); ?>
                    <?php echo SecurityHelper::renderCsrfTokenField($session); ?>
                    <div class="form-group">
                        <label for="login">Email or Registration Number</label>
                        <input
                            type="text"
                            id="login"
                            name="login"
                            class="form-control"
                            required
                            placeholder="student@college.edu or REG12345"
                            autocomplete="username"
                        >
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            required
                            placeholder="Enter your password"
                            autocomplete="current-password"
                        >
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        Sign In
                    </button>
                </form>

                <div class="student-login-actions">
                    <a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl('login.php', ['portal' => 'admin'])); ?>">Staff/Admin login</a>
                    <a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl('../index.php', ['portal' => 'student'])); ?>">Back to home</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
