<?php
/**
 * DEV TOOL - resets the password of one account from the command line.
 *
 *   php tools\reset_password.php <admin|instructor|student> <login ID number> [new password]
 *
 * The ID is the number typed at login (admin_number, instructor_number or student_number).
 * Without a password, "Demo#2026" is used. Command line only: do not expose this on the web.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../assets/php/config.php';

$tables = [
    'admin'      => ['admin',      'admin_number'],
    'instructor' => ['instructor', 'instructor_number'],
    'student'    => ['student',    'student_number'],
];
$role     = $argv[1] ?? '';
$number   = $argv[2] ?? '';
$password = $argv[3] ?? 'Demo#2026';

if (!isset($tables[$role]) || !ctype_digit($number)) {
    fwrite(STDERR, "Usage: php tools\\reset_password.php <admin|instructor|student> <login ID number> [new password]\n");
    exit(1);
}

try {
    [$table, $column] = $tables[$role];
    $db = getConnection();
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $id = (int)$number;
    $stmt = $db->prepare("UPDATE `$table` SET password = ? WHERE `$column` = ?");
    $stmt->bind_param('si', $hash, $id);
    $stmt->execute();
    if ($stmt->affected_rows < 1) {
        fwrite(STDERR, "No $role found with ID $number.\n");
        exit(1);
    }
    echo "Password for $role $number was reset" . (isset($argv[3]) ? '.' : " to the default (Demo#2026).") . "\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Reset failed: ' . $e->getMessage() . "\n");
    exit(1);
}
