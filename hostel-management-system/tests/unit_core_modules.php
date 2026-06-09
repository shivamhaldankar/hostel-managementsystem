<?php
declare(strict_types=1);

/**
 * Lightweight unit tests for core hostel management modules.
 *
 * Run with:
 * C:\xampp\php\php.exe tests\unit_core_modules.php
 */

$sessionDirectory = __DIR__ . '/tmp-sessions';
if (!is_dir($sessionDirectory)) {
    mkdir($sessionDirectory, 0755, true);
}

session_save_path($sessionDirectory);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('UTC');

define('CURRENT_PORTAL', 'student');
define('ENABLE_CSRF_PROTECTION', true);
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_ATTEMPT_WINDOW', 900);
define('LOGIN_LOCKOUT_SECONDS', 900);

require_once __DIR__ . '/../config/SecurityHelper.php';
require_once __DIR__ . '/../config/SessionManager.php';

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'UnitTestAgent/1.0';

$session = new SessionManager(null);

$tests = [];

function recordTest(array &$tests, string $id, string $module, string $input, string $expected, string $actual, bool $passed): void
{
    $tests[] = [
        'id' => $id,
        'module' => $module,
        'input' => $input,
        'expected' => $expected,
        'actual' => $actual,
        'status' => $passed ? 'Pass' : 'Fail',
    ];
}

$sanitizedEmail = SecurityHelper::sanitizeEmail('student@hostel.com');
recordTest(
    $tests,
    'TC01',
    'SecurityHelper::sanitizeEmail',
    'student@hostel.com',
    'Valid sanitized email returned',
    (string)$sanitizedEmail,
    $sanitizedEmail === 'student@hostel.com'
);

$invalidEmail = SecurityHelper::sanitizeEmail('invalid-email');
recordTest(
    $tests,
    'TC02',
    'SecurityHelper::sanitizeEmail',
    'invalid-email',
    'false returned',
    var_export($invalidEmail, true),
    $invalidEmail === false
);

$cleanString = SecurityHelper::sanitizeString('<script>alert(1)</script>Hostel Issue');
recordTest(
    $tests,
    'TC03',
    'SecurityHelper::sanitizeString',
    '<script>alert(1)</script>Hostel Issue',
    'Script tags removed and text preserved',
    $cleanString,
    $cleanString === 'alert(1)Hostel Issue'
);

$strongPassword = SecurityHelper::validatePasswordStrength('Admin@123');
recordTest(
    $tests,
    'TC04',
    'SecurityHelper::validatePasswordStrength',
    'Admin@123',
    'valid=true',
    'valid=' . ($strongPassword['valid'] ? 'true' : 'false') . '; message=' . $strongPassword['message'],
    $strongPassword['valid'] === true
);

$weakPassword = SecurityHelper::validatePasswordStrength('admin123');
recordTest(
    $tests,
    'TC05',
    'SecurityHelper::validatePasswordStrength',
    'admin123',
    'Uppercase/special-character validation failure',
    'valid=' . ($weakPassword['valid'] ? 'true' : 'false') . '; message=' . $weakPassword['message'],
    $weakPassword['valid'] === false && $weakPassword['message'] === 'Password must contain at least one uppercase letter'
);

$validUpload = SecurityHelper::validateFileUpload(
    [
        'name' => 'proof.png',
        'size' => 2048,
        'error' => UPLOAD_ERR_OK,
    ],
    ['jpg', 'jpeg', 'png'],
    5242880
);
recordTest(
    $tests,
    'TC06',
    'SecurityHelper::validateFileUpload',
    'proof.png, 2KB',
    'valid=true',
    'valid=' . ($validUpload['valid'] ? 'true' : 'false') . '; message=' . $validUpload['message'],
    $validUpload['valid'] === true
);

$invalidUploadType = SecurityHelper::validateFileUpload(
    [
        'name' => 'proof.exe',
        'size' => 2048,
        'error' => UPLOAD_ERR_OK,
    ],
    ['jpg', 'jpeg', 'png'],
    5242880
);
recordTest(
    $tests,
    'TC07',
    'SecurityHelper::validateFileUpload',
    'proof.exe, 2KB',
    'File type not allowed',
    $invalidUploadType['message'],
    $invalidUploadType['valid'] === false && $invalidUploadType['message'] === 'File type not allowed'
);

$oversizedUpload = SecurityHelper::validateFileUpload(
    [
        'name' => 'proof.jpg',
        'size' => 6291456,
        'error' => UPLOAD_ERR_OK,
    ],
    ['jpg', 'jpeg', 'png'],
    5242880
);
recordTest(
    $tests,
    'TC08',
    'SecurityHelper::validateFileUpload',
    'proof.jpg, 6MB',
    'File size exceeds maximum allowed',
    $oversizedUpload['message'],
    $oversizedUpload['valid'] === false && $oversizedUpload['message'] === 'File size exceeds maximum allowed'
);

$user = [
    'user_id' => 5,
    'email' => 'student@hostel.com',
    'full_name' => 'Test Student',
    'role' => 'student',
    'auth_type' => 'student',
];
$sessionCreated = $session->createSession($user);
recordTest(
    $tests,
    'TC09',
    'SessionManager::createSession',
    'Student session payload',
    'Session created successfully',
    $sessionCreated ? 'true' : 'false',
    $sessionCreated === true
);

$hasStudentRole = $session->hasRole('student');
recordTest(
    $tests,
    'TC10',
    'SessionManager::hasRole',
    'student',
    'true',
    $hasStudentRole ? 'true' : 'false',
    $hasStudentRole === true
);

$csrfToken = $session->getCsrfToken();
$validCsrf = $session->verifyCsrfToken($csrfToken);
recordTest(
    $tests,
    'TC11',
    'SessionManager::verifyCsrfToken',
    'Generated CSRF token',
    'true',
    $validCsrf ? 'true' : 'false',
    $validCsrf === true
);

$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['csrf_token'] = $csrfToken;
$postActionResult = 'No exception';
$postActionPassed = true;

try {
    SecurityHelper::requirePostAction($session);
} catch (Exception $exception) {
    $postActionPassed = false;
    $postActionResult = $exception->getMessage();
}

recordTest(
    $tests,
    'TC12',
    'SecurityHelper::requirePostAction',
    'POST + valid CSRF token',
    'No exception',
    $postActionResult,
    $postActionPassed
);

$passedCount = 0;
foreach ($tests as $test) {
    if ($test['status'] === 'Pass') {
        $passedCount++;
    }
}

echo "Hostel Management System - Unit Test Results\n";
echo "Executed on: " . gmdate('Y-m-d H:i:s') . " UTC\n\n";
echo str_pad('ID', 6)
    . str_pad('Module', 42)
    . str_pad('Status', 8)
    . "Actual Output\n";
echo str_repeat('-', 100) . "\n";

foreach ($tests as $test) {
    echo str_pad($test['id'], 6)
        . str_pad(substr($test['module'], 0, 40), 42)
        . str_pad($test['status'], 8)
        . $test['actual'] . "\n";
}

echo "\nSummary: {$passedCount}/" . count($tests) . " tests passed.\n";
