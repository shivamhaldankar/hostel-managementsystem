<?php
/**
 * Index/Entry Point for Hostel Management System
 * Redirects authenticated users to dashboard and everyone else to student login
 */

session_start();

// Check if user is already authenticated
if (isset($_SESSION['user_id'])) {
    header('Location: /SOFTWARE/hostel-management-system/pages/dashboard.php');
    exit;
}

// Redirect to student sign in by default
header('Location: /SOFTWARE/hostel-management-system/pages/student-login.php');
exit;
?>
