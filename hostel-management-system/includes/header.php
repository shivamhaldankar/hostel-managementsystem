<?php
/**
 * Header Include File
 * Common header for all pages
 */

// Ensure session is validated
if (!$session->validateSession() && strpos($_SERVER['REQUEST_URI'], 'login') === false) {
    header('Location: ' . buildPortalUrl(APP_BASE_URL . '/pages/' . portalLoginPage()));
    exit;
}

if (
    $session->getPortalValue('force_password_change', false) &&
    !$session->hasRole('student') &&
    strpos($_SERVER['REQUEST_URI'], '/pages/profile.php') === false &&
    strpos($_SERVER['REQUEST_URI'], '/pages/logout.php') === false
) {
    header('Location: ' . buildPortalUrl(APP_BASE_URL . '/pages/profile.php', ['error' => 'Change the default admin password before continuing.']));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - <?php echo htmlspecialchars($page_title ?? 'Home'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/SOFTWARE/hostel-management-system/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php $is_student = $session->hasRole('student'); ?>
    <nav class="navbar">
        <div class="navbar-container">
            <a class="navbar-logo" href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl(APP_BASE_URL . '/pages/dashboard.php')); ?>">
                <span class="navbar-logo-mark"><i class="fas fa-building"></i></span>
                <span>
                    <strong><?php echo APP_NAME; ?></strong>
                    <small><?php echo $is_student ? 'Student Portal' : 'Operations Console'; ?></small>
                </span>
            </a>

            <button class="navbar-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" data-nav-toggle>
                <span></span>
                <span></span>
                <span></span>
            </button>

            <div class="navbar-panel" data-nav-panel>
                <ul class="navbar-menu">
                    <li><a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl(APP_BASE_URL . '/pages/dashboard.php')); ?>"><i class="fas fa-chart-line"></i> Dashboard</a></li>
                    <?php if ($is_student): ?>
                        <li><a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl(APP_BASE_URL . '/pages/my-room.php')); ?>"><i class="fas fa-bed"></i> My Room</a></li>
                        <li><a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl(APP_BASE_URL . '/pages/room-change-requests.php')); ?>"><i class="fas fa-exchange-alt"></i> Room Change</a></li>
                    <?php endif; ?>
                    <li><a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl(APP_BASE_URL . '/pages/complaints.php')); ?>"><i class="fas fa-comment-dots"></i> Complaints</a></li>
                    <?php if (!$is_student): ?>
                        <li><a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl(APP_BASE_URL . '/pages/room-change-requests.php')); ?>"><i class="fas fa-exchange-alt"></i> Room Change</a></li>
                    <?php endif; ?>

                    <?php if ($session->hasRole('admin')): ?>
                        <li class="dropdown">
                            <a href="#"><i class="fas fa-users-cog"></i> Management</a>
                            <ul class="dropdown-menu">
                                <li><a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl(APP_BASE_URL . '/pages/students.php')); ?>">Students</a></li>
                                <li><a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl(APP_BASE_URL . '/pages/rooms.php')); ?>">Rooms</a></li>
                                <li><a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl(APP_BASE_URL . '/pages/allocations.php')); ?>">Allocations</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>

                    <?php if ($session->hasAnyRole(['admin', 'staff'])): ?>
                        <li><a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl(APP_BASE_URL . '/pages/reports.php')); ?>"><i class="fas fa-file-alt"></i> Reports</a></li>
                    <?php endif; ?>

                    <li><a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl(APP_BASE_URL . '/pages/payments.php')); ?>"><i class="fas fa-credit-card"></i> Payments</a></li>
                </ul>

                <div class="navbar-user">
                    <div class="navbar-user-meta">
                        <span class="navbar-user-role"><?php echo $is_student ? 'Student' : ucfirst($session->getUserRole() ?: 'User'); ?></span>
                        <strong><?php echo htmlspecialchars($session->getUserFullName() ?: $session->getUserEmail()); ?></strong>
                    </div>

                    <ul class="navbar-menu navbar-user-actions">
                        <li class="dropdown user-menu">
                            <a href="#"><i class="fas fa-user-circle"></i> Account</a>
                            <ul class="dropdown-menu dropdown-menu-right">
                                <li><a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl(APP_BASE_URL . '/pages/profile.php')); ?>">Profile</a></li>
                                <li><hr></li>
                                <li><a href="<?php echo SecurityHelper::sanitizeOutput(buildPortalUrl(APP_BASE_URL . '/pages/logout.php')); ?>">Logout</a></li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="page-shell">
        <div class="container">
