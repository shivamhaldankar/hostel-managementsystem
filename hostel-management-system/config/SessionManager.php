<?php
/**
 * Session Manager Class
 * 
 * Handles secure session management and authentication
 * Implements session fixation prevention and token-based protection
 * 
 * @version 1.0.0
 * @author Senior Developer
 */

class SessionManager {
    private $db;
    private $session_timeout = 1800; // 30 minutes
    
    /**
     * Constructor
     * 
     * @param Database $db Database instance
     */
    public function __construct($db) {
        $this->db = $db;
        
        // Session is already started in config.php
        // No need to start or configure it here
    }
    
    /**
     * Create user session after successful login
     * 
     * @param array $user User data from database
     * @return bool
     */
    public function createSession($user) {
        try {
            // Regenerate session ID to prevent fixation
            session_regenerate_id(true);
            
            // Store user information in session
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['auth_type'] = $user['auth_type'] ?? 'user';
            $_SESSION['login_time'] = time();
            $_SESSION['ip_address'] = $this->getClientIP();
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
            
            // Generate and store CSRF token
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            
            return true;
            
        } catch (Exception $e) {
            error_log('Session creation error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Check if user is authenticated
     * 
     * @return bool
     */
    public function isAuthenticated() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    /**
     * Validate session security
     * Check for session hijacking attempts
     * 
     * @return bool
     */
    public function validateSession() {
        if (!$this->isAuthenticated()) {
            return false;
        }
        
        // Check session timeout
        if (time() - $_SESSION['login_time'] > $this->session_timeout) {
            $this->destroySession();
            return false;
        }
        
        // Validate user agent hasn't changed
        if ($_SESSION['user_agent'] !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
            $this->destroySession();
            return false;
        }
        
        // Validate IP address hasn't changed (optional, useful for security)
        if ($_SESSION['ip_address'] !== $this->getClientIP()) {
            $this->destroySession();
            return false;
        }
        
        // Update session timeout
        $_SESSION['login_time'] = time();
        
        return true;
    }
    
    /**
     * Verify CSRF token
     * 
     * @param string $token Token to verify
     * @return bool
     */
    public function verifyCsrfToken($token) {
        if (!isset($_SESSION['csrf_token'])) {
            return false;
        }
        
        return hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Get CSRF token
     * 
     * @return string
     */
    public function getCsrfToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Get authenticated user role
     * 
     * @return string|null
     */
    public function getUserRole() {
        return $_SESSION['role'] ?? null;
    }
    
    /**
     * Check if user has specific role
     * 
     * @param string $role Role to check
     * @return bool
     */
    public function hasRole($role) {
        if (!isset($_SESSION['role'])) {
            return false;
        }

        $current_role = $_SESSION['role'];

        // Treat admin and staff as the same operational role across the app.
        if ($role === 'admin') {
            return in_array($current_role, ['admin', 'staff'], true);
        }

        if ($role === 'staff') {
            return in_array($current_role, ['admin', 'staff'], true);
        }

        return $current_role === $role;
    }
    
    /**
     * Get user ID
     * 
     * @return int|null
     */
    public function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }
    
    /**
     * Get user email
     * 
     * @return string|null
     */
    public function getUserEmail() {
        return $_SESSION['email'] ?? null;
    }

    /**
     * Get authenticated user full name
     *
     * @return string|null
     */
    public function getUserFullName() {
        return $_SESSION['full_name'] ?? null;
    }

    /**
     * Get authentication type
     *
     * @return string
     */
    public function getAuthType() {
        return $_SESSION['auth_type'] ?? 'user';
    }
    
    /**
     * Destroy session and logout user
     * 
     * @return void
     */
    public function destroySession() {
        // Clear session variables
        $_SESSION = [];
        
        // Delete session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        
        // Destroy session
        session_destroy();
    }
    
    /**
     * Get client IP address
     * Handles proxy and load balancer scenarios
     * 
     * @return string
     */
    private function getClientIP() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            // Handle multiple IPs (take the first one)
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($ips[0]);
        } else {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        }
        
        // Validate IP
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
        
        return '';
    }
}
?>
