<?php
/**
 * Login Page
 * Secure authentication with session management
 */

require_once '../config/config.php';

// Check if already logged in for this portal
if ($session->validateSession()) {
    header('Location: ' . buildPortalUrl('dashboard.php'));
    exit;
}

$page_title = 'Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Hostel Management System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-title">
                <h1>HMS</h1>
                <p>Hostel Management System</p>
            </div>
            
            <?php
            // Display error message if login failed
            if (isset($_GET['error'])) {
                $error = htmlspecialchars($_GET['error']);
                echo '<div class="alert alert-danger">' . $error . '</div>';
            }
            ?>
            
            <div class="login-role-switch">
                <a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl('login.php', ['portal' => 'admin'])); ?>" class="active">Staff/Admin</a>
                <a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl('student-login.php', ['portal' => 'student'])); ?>">Student</a>
            </div>

            <form method="POST" action="../actions/login_process.php" class="login-form">
                <?php echo renderPortalField(); ?>
                <?php echo SecurityHelper::renderCsrfTokenField($session); ?>
                <div class="form-group">
                    <label for="login">Email Address</label>
                    <input 
                        type="text" 
                        id="login" 
                        name="login" 
                        class="form-control" 
                        required 
                        placeholder="admin@hostel.com"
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
                
                <div class="form-group">
                    <input type="checkbox" id="remember" name="remember" />
                    <label for="remember" style="display: inline; margin: 0;">Remember me</label>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
            </form>
            
            <hr style="margin: 1.5rem 0;">
            
            <p style="text-align: center; color: var(--dark-gray); font-size: 0.9rem;">
                <strong>Initial staff/admin setup:</strong><br>
                The seeded admin account uses the configured default email.<br>
                Change that password immediately after first sign-in.<br><br>
                <strong>Student Accounts:</strong><br>
                New students should use the dedicated<br>
                <a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl('student-login.php', ['portal' => 'student'])); ?>">Student Sign In page</a>
            </p>
        </div>
    </div>
</body>
</html>
