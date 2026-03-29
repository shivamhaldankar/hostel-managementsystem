<?php
require_once 'config/config.php';

$password = 'Admin@123';
$hash = '$2y$10$jrrjTH1Tsy5E.G7hri36SONtt33/Moe.T2Pzdux.Ul5ATM20fdxJm';

echo "<h2>Password Verification Test</h2>";
echo "<p>Password: " . htmlspecialchars($password) . "</p>";
echo "<p>Hash: " . htmlspecialchars($hash) . "</p>";

$verify = password_verify($password, $hash);

echo "<p><strong>password_verify() result: </strong>";
if ($verify) {
    echo "<span style='color: green;'>TRUE - Password matches!</span>";
} else {
    echo "<span style='color: red;'>FALSE - Password does NOT match!</span>";
}
echo "</p>";

// Also test with SecurityHelper
$verify2 = SecurityHelper::verifyPassword($password, $hash);
echo "<p><strong>SecurityHelper::verifyPassword() result: </strong>";
if ($verify2) {
    echo "<span style='color: green;'>TRUE - Password matches!</span>";
} else {
    echo "<span style='color: red;'>FALSE - Password does NOT match!</span>";
}
echo "</p>";

// Try to hash the password and see what we get
$newhash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
echo "<p><strong>New hash generated:</strong> " . htmlspecialchars($newhash) . "</p>";
echo "<p><strong>Does new hash match password?</strong> " . (password_verify($password, $newhash) ? 'YES' : 'NO') . "</p>";
?>
