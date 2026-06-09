<?php
/**
 * Security Helper Class
 * 
 * Provides security utilities for password hashing, input validation,
 * XSS prevention, and other security functions
 * 
 * @version 1.0.0
 * @author Senior Developer
 */

class SecurityHelper {
    private const RATE_LIMIT_SESSION_KEY = 'rate_limits';
    
    /**
     * Hash password using bcrypt
     * 
     * @param string $password Plain text password
     * @return string Hashed password
     */
    public static function hashPassword($password) {
        if (strlen($password) < 8) {
            throw new Exception('Password must be at least 8 characters');
        }
        
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
    }
    
    /**
     * Verify password
     * 
     * @param string $password Plain text password
     * @param string $hash Hashed password from database
     * @return bool
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * Sanitize string input (prevent XSS)
     * 
     * @param string $input User input
     * @return string Sanitized string
     */
    public static function sanitizeString($input) {
        return htmlspecialchars(
            strip_tags($input),
            ENT_QUOTES,
            'UTF-8'
        );
    }
    
    /**
     * Sanitize email input
     * 
     * @param string $email Email to validate
     * @return string|false Sanitized email or false if invalid
     */
    public static function sanitizeEmail($email) {
        $email = filter_var($email, FILTER_SANITIZE_EMAIL);
        
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $email;
        }
        
        return false;
    }
    
    /**
     * Validate email format
     * 
     * @param string $email Email to validate
     * @return bool
     */
    public static function isValidEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Validate password strength
     * 
     * Requirements:
     * - At least 8 characters
     * - At least one uppercase letter
     * - At least one lowercase letter
     * - At least one digit
     * - At least one special character
     * 
     * @param string $password Password to validate
     * @return array Array with 'valid' bool and 'message' string
     */
    public static function validatePasswordStrength($password) {
        $result = [
            'valid' => true,
            'message' => 'Password is strong'
        ];
        
        if (strlen($password) < 8) {
            $result['valid'] = false;
            $result['message'] = 'Password must be at least 8 characters';
            return $result;
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            $result['valid'] = false;
            $result['message'] = 'Password must contain at least one uppercase letter';
            return $result;
        }
        
        if (!preg_match('/[a-z]/', $password)) {
            $result['valid'] = false;
            $result['message'] = 'Password must contain at least one lowercase letter';
            return $result;
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            $result['valid'] = false;
            $result['message'] = 'Password must contain at least one digit';
            return $result;
        }
        
        if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};:\'",.<>?\/\\|`~]/', $password)) {
            $result['valid'] = false;
            $result['message'] = 'Password must contain at least one special character';
            return $result;
        }
        
        return $result;
    }
    
    /**
     * Validate phone number
     * 
     * @param string $phone Phone number
     * @return bool
     */
    public static function isValidPhone($phone) {
        return preg_match('/^[0-9\-\+\(\)\s]{10,}$/', $phone) === 1;
    }
    
    /**
     * Escape string for database queries (backup to prepared statements)
     * NOTE: Always use prepared statements instead of this function
     * 
     * @param mysqli $connection Database connection
     * @param string $input Input to escape
     * @return string Escaped string
     */
    public static function escapeString($connection, $input) {
        return $connection->real_escape_string($input);
    }
    
    /**
     * Sanitize output (prevent XSS)
     * 
     * @param mixed $output Data to sanitize
     * @return string|null
     */
    public static function sanitizeOutput($output) {
        if ($output === null) {
            return '';
        }
        
        return htmlspecialchars($output, ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Generate random token
     * 
     * @param int $length Token length in bytes
     * @return string Hex-encoded random token
     */
    public static function generateToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
    
    /**
     * Verify CSRF token (wrapper for session manager)
     * 
     * @param string $token Token from form/request
     * @return bool
     */
    public static function verifyCsrfToken($token) {
        return hash_equals($_SESSION['csrf_token'] ?? '', $token);
    }

    /**
     * Render hidden CSRF input for forms
     *
     * @param SessionManager $session
     * @return string
     */
    public static function renderCsrfTokenField($session) {
        return '<input type="hidden" name="csrf_token" value="' . self::sanitizeOutput($session->getCsrfToken()) . '">';
    }

    /**
     * Ensure the current request is POST and carries a valid CSRF token
     *
     * @param SessionManager $session
     * @return void
     */
    public static function requirePostAction($session) {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            throw new Exception('Invalid request method');
        }

        if (!defined('ENABLE_CSRF_PROTECTION') || ENABLE_CSRF_PROTECTION !== true) {
            return;
        }

        $token = $_POST['csrf_token'] ?? '';
        if (!$session->verifyCsrfToken($token)) {
            throw new Exception('Security token validation failed. Please retry the action.');
        }
    }

    /**
     * Guard against repeated authentication attempts
     *
     * @param string $scope
     * @param string $identifier
     * @return void
     */
    public static function enforceRateLimit($scope, $identifier) {
        $record = self::getRateLimitRecord($scope, $identifier);
        $now = time();

        if (($record['locked_until'] ?? 0) > $now) {
            $retry_after = (int)ceil((($record['locked_until'] ?? $now) - $now) / 60);
            throw new Exception('Too many sign-in attempts. Try again in ' . max($retry_after, 1) . ' minute(s).');
        }
    }

    /**
     * Record a failed authentication attempt
     *
     * @param string $scope
     * @param string $identifier
     * @return void
     */
    public static function registerRateLimitFailure($scope, $identifier) {
        $key = self::buildRateLimitKey($scope, $identifier);
        $now = time();
        $window_started_at = $now;
        $attempts = 1;
        $locked_until = 0;

        if (!isset($_SESSION[self::RATE_LIMIT_SESSION_KEY])) {
            $_SESSION[self::RATE_LIMIT_SESSION_KEY] = [];
        }

        $existing = $_SESSION[self::RATE_LIMIT_SESSION_KEY][$key] ?? null;
        if (is_array($existing) && ($now - (int)($existing['window_started_at'] ?? 0)) <= LOGIN_ATTEMPT_WINDOW) {
            $window_started_at = (int)$existing['window_started_at'];
            $attempts = (int)($existing['attempts'] ?? 0) + 1;
        }

        if ($attempts >= LOGIN_MAX_ATTEMPTS) {
            $locked_until = $now + LOGIN_LOCKOUT_SECONDS;
        }

        $_SESSION[self::RATE_LIMIT_SESSION_KEY][$key] = [
            'attempts' => $attempts,
            'window_started_at' => $window_started_at,
            'locked_until' => $locked_until
        ];
    }

    /**
     * Clear authentication rate-limit state after a successful login
     *
     * @param string $scope
     * @param string $identifier
     * @return void
     */
    public static function clearRateLimit($scope, $identifier) {
        $key = self::buildRateLimitKey($scope, $identifier);
        unset($_SESSION[self::RATE_LIMIT_SESSION_KEY][$key]);
    }
    
    /**
     * Validate file upload
     * 
     * @param array $file File from $_FILES
     * @param array $allowed_types Allowed file types (extensions)
     * @param int $max_size Maximum file size in bytes
     * @return array Validation result with 'valid' and 'message'
     */
    public static function validateFileUpload($file, $allowed_types = [], $max_size = 5242880) {
        $result = [
            'valid' => true,
            'message' => 'File is valid'
        ];
        
        if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
            $result['valid'] = false;
            $result['message'] = 'File upload error';
            return $result;
        }
        
        if ($file['size'] > $max_size) {
            $result['valid'] = false;
            $result['message'] = 'File size exceeds maximum allowed';
            return $result;
        }
        
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!empty($allowed_types) && !in_array($file_extension, $allowed_types)) {
            $result['valid'] = false;
            $result['message'] = 'File type not allowed';
            return $result;
        }
        
        return $result;
    }
    
    /**
     * Log security event to audit log
     * 
     * @param Database $db Database instance
     * @param int $user_id User ID
     * @param string $action Action performed
     * @param string $entity_type Entity type
     * @param int $entity_id Entity ID
     * @param array $old_values Old values (before change)
     * @param array $new_values New values (after change)
     * @return bool
     */
    public static function logAudit($db, $user_id, $action, $entity_type = null, $entity_id = null, $old_values = null, $new_values = null) {
        try {
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
            
            $query = "INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_values, new_values, ip_address) 
                      VALUES (?, ?, ?, ?, ?, ?, ?)";
            
            $params = [
                $user_id,
                $action,
                $entity_type,
                $entity_id,
                $old_values ? json_encode($old_values) : null,
                $new_values ? json_encode($new_values) : null,
                $ip_address
            ];
            
            return $db->execute($query, $params, "issiiss");
            
        } catch (Exception $e) {
            error_log('Audit log error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Build a stable rate-limit key using scope, client IP, and identifier
     *
     * @param string $scope
     * @param string $identifier
     * @return string
     */
    private static function buildRateLimitKey($scope, $identifier) {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        return strtolower(trim($scope)) . ':' . hash('sha256', strtolower(trim($identifier)) . '|' . $ip_address);
    }

    /**
     * Read the current rate-limit state for a scope/identifier pair
     *
     * @param string $scope
     * @param string $identifier
     * @return array
     */
    private static function getRateLimitRecord($scope, $identifier) {
        $key = self::buildRateLimitKey($scope, $identifier);
        $record = $_SESSION[self::RATE_LIMIT_SESSION_KEY][$key] ?? [];

        if (!is_array($record)) {
            return [];
        }

        $now = time();
        if (($record['locked_until'] ?? 0) <= $now && ($now - (int)($record['window_started_at'] ?? 0)) > LOGIN_ATTEMPT_WINDOW) {
            unset($_SESSION[self::RATE_LIMIT_SESSION_KEY][$key]);
            return [];
        }

        return $record;
    }
}
?>
