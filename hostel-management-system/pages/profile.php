<?php
/**
 * User Profile Page
 * Manage user account settings
 */

require_once '../config/config.php';

$page_title = 'User Profile';

// Check authentication
if (!$session->validateSession()) {
    header('Location: ' . buildPortalUrl(portalLoginPage()));
    exit;
}

$user_id = $session->getUserId();
$is_student = $session->hasRole('student');

try {
    if ($is_student) {
        $query = "SELECT
                    student_id AS user_id,
                    email,
                    CONCAT(first_name, ' ', last_name) AS full_name,
                    'student' AS role,
                    created_at,
                    registration_number,
                    course,
                    academic_year
                  FROM students
                  WHERE student_id = ?";
        $user = $db->getRow($query, [$user_id], 'i');
    } else {
        // Fetch current user info
        $query = "SELECT user_id, email, full_name, role, created_at FROM users WHERE user_id = ?";
        $user = $db->getRow($query, [$user_id], 'i');
    }
    
    if (!$user) {
        throw new Exception('User not found');
    }
    
} catch (Exception $e) {
    error_log('Profile error: ' . $e->getMessage());
    $error = 'Error loading profile';
}

include '../includes/header.php';
?>

    <div class="card" style="max-width: 600px; margin: 2rem auto;">
        <div class="card-header">My Profile</div>
        
        <div class="card-body">
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <?php echo SecurityHelper::sanitizeOutput($_GET['success']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger">
                    <?php echo SecurityHelper::sanitizeOutput($_GET['error']); ?>
                </div>
            <?php endif; ?>

            <?php if (!$is_student && $session->getPortalValue('force_password_change', false)): ?>
                <div class="alert alert-warning">
                    Your account is still using the default admin password. Update it now to continue using the system.
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo SecurityHelper::sanitizeOutput($error); ?></div>
            <?php endif; ?>
            
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" class="form-control" value="<?php echo SecurityHelper::sanitizeOutput($user['email']); ?>" disabled>
            </div>
            
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" class="form-control" value="<?php echo SecurityHelper::sanitizeOutput($user['full_name']); ?>" disabled>
            </div>
            
            <div class="form-group">
                <label>Role</label>
                <input type="text" class="form-control" value="<?php echo ucfirst($user['role']); ?>" disabled>
            </div>

            <?php if ($is_student): ?>
                <div class="form-group">
                    <label>Registration Number</label>
                    <input type="text" class="form-control" value="<?php echo SecurityHelper::sanitizeOutput($user['registration_number']); ?>" disabled>
                </div>

                <div class="form-group">
                    <label>Course</label>
                    <input type="text" class="form-control" value="<?php echo SecurityHelper::sanitizeOutput($user['course']); ?>" disabled>
                </div>

                <div class="form-group">
                    <label>Academic Year</label>
                    <input type="text" class="form-control" value="<?php echo SecurityHelper::sanitizeOutput($user['academic_year']); ?>" disabled>
                </div>
            <?php endif; ?>
            
            <div class="form-group">
                <label>Member Since</label>
                <input type="text" class="form-control" value="<?php echo date('F d, Y', strtotime($user['created_at'])); ?>" disabled>
            </div>
            
            <hr>
            
            <h3>Change Password</h3>
            <p class="text-muted">Use your current password, then set a stronger replacement for your <?php echo $is_student ? 'student' : 'staff/admin'; ?> account.</p>
            
            <form method="POST" action="../actions/update_password.php" class="mt-3">
                <?php echo renderPortalField(); ?>
                <?php echo SecurityHelper::renderCsrfTokenField($session); ?>
                <div class="form-group">
                    <label>Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" class="form-control" required>
                    <small class="text-muted">Minimum 8 characters with uppercase, lowercase, number, and special character</small>
                </div>
                
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Update Password</button>
            </form>
        </div>
    </div>

<?php include '../includes/footer.php'; ?>
