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
    private $current_portal;
    
    /**
     * Constructor
     * 
     * @param Database $db Database instance
     */
    public function __construct($db) {
        $this->db = $db;
        $this->current_portal = defined('CURRENT_PORTAL') ? CURRENT_PORTAL : 'student';
        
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

            $_SESSION['portal_sessions'][$this->current_portal] = [
                'user_id' => $user['user_id'],
                'email' => $user['email'],
                'full_name' => $user['full_name'],
                'role' => $user['role'],
                'auth_type' => $user['auth_type'] ?? 'user',
                'login_time' => time(),
                'ip_address' => $this->getClientIP(),
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'csrf_token' => bin2hex(random_bytes(32)),
                'force_password_change' => false
            ];
            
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
        $portal_session = $this->getPortalSession();
        return isset($portal_session['user_id']) && !empty($portal_session['user_id']);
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
        $portal_session = $this->getPortalSession();

        if (time() - $portal_session['login_time'] > $this->session_timeout) {
            $this->destroySession();
            return false;
        }
        
        // Validate user agent hasn't changed
        if (($portal_session['user_agent'] ?? '') !== ($_SERVER['HTTP_USER_AGENT'] ?? '')) {
            $this->destroySession();
            return false;
        }
        
        // Validate IP address hasn't changed (optional, useful for security)
        if (($portal_session['ip_address'] ?? '') !== $this->getClientIP()) {
            $this->destroySession();
            return false;
        }
        
        // Update session timeout
        $_SESSION['portal_sessions'][$this->current_portal]['login_time'] = time();
        
        return true;
    }
    
    /**
     * Verify CSRF token
     * 
     * @param string $token Token to verify
     * @return bool
     */
    public function verifyCsrfToken($token) {
        $portal_session = $this->getPortalSession();

        if (!isset($portal_session['csrf_token'])) {
            return false;
        }
        
        return hash_equals($portal_session['csrf_token'], $token);
    }
    
    /**
     * Get CSRF token
     * 
     * @return string
     */
    public function getCsrfToken() {
        if (!isset($_SESSION['portal_sessions'][$this->current_portal]['csrf_token'])) {
            $_SESSION['portal_sessions'][$this->current_portal]['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        return $_SESSION['portal_sessions'][$this->current_portal]['csrf_token'];
    }
    
    /**
     * Get authenticated user role
     * 
     * @return string|null
     */
    public function getUserRole() {
        $portal_session = $this->getPortalSession();
        return $portal_session['role'] ?? null;
    }
    
    /**
     * Check if user has specific role
     * 
     * @param string $role Role to check
     * @return bool
     */
    public function hasRole($role) {
        $portal_session = $this->getPortalSession();

        if (!isset($portal_session['role'])) {
            return false;
        }
        
        return $portal_session['role'] === $role;
    }

    /**
     * Check if authenticated user has any role from the provided list
     *
     * @param array $roles
     * @return bool
     */
    public function hasAnyRole($roles) {
        $portal_session = $this->getPortalSession();

        if (!isset($portal_session['role']) || !is_array($roles)) {
            return false;
        }

        return in_array($portal_session['role'], $roles, true);
    }
    
    /**
     * Get user ID
     * 
     * @return int|null
     */
    public function getUserId() {
        $portal_session = $this->getPortalSession();
        return $portal_session['user_id'] ?? null;
    }
    
    /**
     * Get user email
     * 
     * @return string|null
     */
    public function getUserEmail() {
        $portal_session = $this->getPortalSession();
        return $portal_session['email'] ?? null;
    }

    /**
     * Get authenticated user full name
     *
     * @return string|null
     */
    public function getUserFullName() {
        $portal_session = $this->getPortalSession();
        return $portal_session['full_name'] ?? null;
    }

    /**
     * Get authentication type
     *
     * @return string
     */
    public function getAuthType() {
        $portal_session = $this->getPortalSession();
        return $portal_session['auth_type'] ?? 'user';
    }

    /**
     * Get current portal identifier
     *
     * @return string
     */
    public function getCurrentPortal() {
        return $this->current_portal;
    }

    /**
     * Set a per-portal flag value
     *
     * @param string $key
     * @param mixed $value
     * @return void
     */
    public function setPortalValue($key, $value) {
        if (!isset($_SESSION['portal_sessions'][$this->current_portal])) {
            $_SESSION['portal_sessions'][$this->current_portal] = [];
        }

        $_SESSION['portal_sessions'][$this->current_portal][$key] = $value;
    }

    /**
     * Get a per-portal session value
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function getPortalValue($key, $default = null) {
        $portal_session = $this->getPortalSession();
        return $portal_session[$key] ?? $default;
    }
    
    /**
     * Destroy session and logout user
     * 
     * @return void
     */
    public function destroySession() {
        // Clear session variables
        unset($_SESSION['portal_sessions'][$this->current_portal]);

        if (!empty($_SESSION['portal_sessions'])) {
            return;
        }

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

    /**
     * Get the active portal session payload
     *
     * @return array
     */
    private function getPortalSession() {
        $sessions = $_SESSION['portal_sessions'] ?? [];
        return is_array($sessions) ? ($sessions[$this->current_portal] ?? []) : [];
    }
}
?>
