<?php
/**
 * Global Configuration File
 * 
 * Central configuration for the entire application
 * All environment-specific settings managed here
 * 
 * @version 1.0.0
 */

// Configure session security BEFORE session starts
ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS
ini_set('session.cookie_samesite', 'Strict');

// Start session only once, at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1); // Display errors in development
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Define application constants
define('APP_NAME', 'Hostel Management System');
define('APP_VERSION', '1.0.0');
define('APP_ENV', 'development'); // Change to 'production' for live

// Define paths
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', __DIR__);
define('PAGES_PATH', ROOT_PATH . '/pages');
define('ACTIONS_PATH', ROOT_PATH . '/actions');
define('INCLUDES_PATH', ROOT_PATH . '/includes');

// Session configuration
define('SESSION_TIMEOUT', 1800); // 30 minutes
define('ENABLE_CSRF_PROTECTION', true);

// Security settings
define('PASSWORD_MIN_LENGTH', 8);
define('PASSWORD_HASH_ALGO', PASSWORD_BCRYPT);
define('PASSWORD_HASH_OPTIONS', ['cost' => 10]);

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'hostel_management');
define('DB_USER', 'root');
define('DB_PASS', ''); // Empty password for XAMPP
define('DB_PORT', 3306);

// Pagination
define('ITEMS_PER_PAGE', 10);

// Upload configuration
define('UPLOAD_DIR', ROOT_PATH . '/uploads');
define('ALLOWED_UPLOAD_TYPES', ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']);
define('MAX_UPLOAD_SIZE', 5242880); // 5MB

// Hostel payment configuration
define('HOSTEL_UPI_ID', 'hostel.pay@upi');
define('HOSTEL_UPI_NAME', 'Hostel Management System');
define('HOSTEL_UPI_NOTE_PREFIX', 'Hostel Rent');

// Enable auto-loading of classes
require_once CONFIG_PATH . '/Database.php';
require_once CONFIG_PATH . '/SessionManager.php';
require_once CONFIG_PATH . '/SecurityHelper.php';

// Initialize database connection
$db = new Database();

// Initialize session manager
$session = new SessionManager($db);

// Security helper
$security = new SecurityHelper();

// Check if uploads directory exists
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// Log directory
if (!is_dir(ROOT_PATH . '/logs')) {
    mkdir(ROOT_PATH . '/logs', 0755, true);
}

// Set default timezone
date_default_timezone_set('UTC');
?>
