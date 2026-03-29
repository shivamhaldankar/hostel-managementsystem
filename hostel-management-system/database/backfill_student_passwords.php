<?php
/**
 * One-time backfill for student password hashes.
 *
 * Initial student password format:
 *   {registration_number}@123
 *
 * Example:
 *   REG1001 -> REG1001@123
 */

require_once __DIR__ . '/../config/config.php';

$students = $db->query(
    "SELECT student_id, registration_number
     FROM students
     WHERE password_hash IS NULL OR password_hash = ''"
);

if ($students === false) {
    exit("Failed to fetch students.\n");
}

if (empty($students)) {
    exit("No student passwords needed backfilling.\n");
}

$updated = 0;

foreach ($students as $student) {
    $password_hash = SecurityHelper::hashPassword($student['registration_number'] . '@123');

    $result = $db->execute(
        "UPDATE students SET password_hash = ? WHERE student_id = ?",
        [$password_hash, (int)$student['student_id']],
        'si'
    );

    if ($result !== false) {
        $updated++;
    }
}

echo "Backfilled passwords for {$updated} student account(s).\n";
?>
