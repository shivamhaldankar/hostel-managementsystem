<?php
require_once 'config/config.php';

$email = 'admin@hostel.com';
$password = 'Admin@123';

echo "<h2>Testing Login Credentials</h2>";
echo "<p>Email: " . htmlspecialchars($email) . "</p>";
echo "<p>Password: " . htmlspecialchars($password) . "</p>";

// Test email sanitization
$sanitized_email = SecurityHelper::sanitizeEmail($email);
echo "<p>Sanitized Email: " . htmlspecialchars($sanitized_email) . "</p>";

// Test database query
$query = "SELECT user_id, email, password_hash, full_name, role, is_active 
          FROM users 
          WHERE email = ? AND is_active = 1";

try {
    $result = $db->getRow($query, [$sanitized_email], 's');
    
    if ($result === false) {
        echo "<p style='color: red;'><strong>ERROR:</strong> User not found in database</p>";
        echo "<p>Database Error: " . $db->getError() . "</p>";
    } else {
        echo "<p style='color: green;'><strong>SUCCESS:</strong> User found</p>";
        echo "<pre>";
        print_r($result);
        echo "</pre>";
        
        // Test password verification
        $hash = $result['password_hash'];
        $verify = SecurityHelper::verifyPassword($password, $hash);
        
        if ($verify) {
            echo "<p style='color: green;'><strong>SUCCESS:</strong> Password matches!</p>";
        } else {
            echo "<p style='color: red;'><strong>ERROR:</strong> Password does not match</p>";
            echo "<p>Expected hash: " . htmlspecialchars($hash) . "</p>";
        }
    }
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>EXCEPTION:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
