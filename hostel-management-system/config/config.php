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

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1); // Display errors in development
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Define application constants
define('APP_NAME', 'Hostel Management System');
define('APP_VERSION', '1.0.0');
define('APP_ENV', 'development'); // Change to 'production' for live
define('APP_BASE_URL', '/SOFTWARE/hostel-management-system');

// Define paths
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', __DIR__);
define('PAGES_PATH', ROOT_PATH . '/pages');
define('ACTIONS_PATH', ROOT_PATH . '/actions');
define('INCLUDES_PATH', ROOT_PATH . '/includes');

// Session configuration
define('SESSION_TIMEOUT', 1800); // 30 minutes
define('ENABLE_CSRF_PROTECTION', true);
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_ATTEMPT_WINDOW', 900);
define('LOGIN_LOCKOUT_SECONDS', 900);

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
define('DEFAULT_ADMIN_EMAIL', 'admin@hostel.com');
define('DEFAULT_ADMIN_PASSWORD', 'Admin@123');

if (!function_exists('resolveRequestedPortal')) {
    function resolveRequestedPortal() {
        $valid_portals = ['admin', 'student'];

        $requested_portal = $_REQUEST['portal'] ?? null;
        if (is_string($requested_portal) && in_array($requested_portal, $valid_portals, true)) {
            return $requested_portal;
        }

        $script_name = basename($_SERVER['SCRIPT_NAME'] ?? '');
        if ($script_name === 'login.php') {
            return 'admin';
        }

        if ($script_name === 'student-login.php') {
            return 'student';
        }

        return 'student';
    }

    function buildPortalUrl($path, $params = []) {
        $query_params = array_merge(['portal' => CURRENT_PORTAL], $params);
        $separator = strpos($path, '?') === false ? '?' : '&';
        return $path . $separator . http_build_query($query_params);
    }

    function renderPortalField() {
        return '<input type="hidden" name="portal" value="' . htmlspecialchars(CURRENT_PORTAL, ENT_QUOTES, 'UTF-8') . '">';
    }

    function portalLoginPage() {
        return CURRENT_PORTAL === 'admin' ? 'login.php' : 'student-login.php';
    }
}

define('CURRENT_PORTAL', resolveRequestedPortal());

// Start session only once, at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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
