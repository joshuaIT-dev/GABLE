<?php
/**
 * DEV ONLY - creates demo accounts so the mood check-in, semester close and history
 * features can be tested on an empty database.
 *
 *   1. Import full_system.sql and run:  php tools\migrate.php
 *   2. Then run:                         php tools\seed_demo.php
 *
 * Never run this against a real database. The passwords are printed to the console.
 * It can be run more than once: accounts that already exist are skipped.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../assets/php/config.php';

const DEMO_PASSWORD = 'Demo#2026';
$college = 'College of Information Technology & Computer Studies';

$db = getConnection();
$db->set_charset('utf8mb4');
$hash = password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT);

function find_id(mysqli $db, string $sql, string $param): ?int {
    $stmt = $db->prepare($sql);
    $stmt->bind_param('s', $param);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_row();
    $stmt->close();
    return $row ? (int)$row[0] : null;
}

try {
    // Rows the application expects to exist.
    $db->query('INSERT IGNORE INTO maintenance_state (id, enabled, generation, deadline) VALUES (1, 0, 0, 0)');
    if (!$db->query('SELECT semester_id FROM student_xp_semesters WHERE closed_at IS NULL LIMIT 1')->fetch_row()) {
        $db->query("INSERT INTO student_xp_semesters (label, scheduled_end) VALUES ('Demo semester', DATE_ADD(CURDATE(), INTERVAL 6 MONTH))");
        echo "Created an open XP semester.\n";
    }

    // Admin
    if (!find_id($db, 'SELECT admin_id FROM admin WHERE admin_number = ?', '1001')) {
        $stmt = $db->prepare('INSERT INTO admin (admin_number, institutional_email, first_name, last_name, college, password) VALUES (1001, ?, ?, ?, ?, ?)');
        $email = 'demo.admin@gable.local'; $first = 'Demo'; $last = 'Admin'; $col = 'Administration';
        $stmt->bind_param('sssss', $email, $first, $last, $col, $hash);
        $stmt->execute(); $stmt->close();
        echo "Created admin 1001\n";
    }

    // Instructor with two assigned subjects for section BSIT 4Z
    $instructorId = find_id($db, 'SELECT instructor_id FROM instructor WHERE instructor_number = ?', '2001');
    if (!$instructorId) {
        $stmt = $db->prepare("INSERT INTO instructor (instructor_number, institutional_email, first_name, last_name, college, program, password, teaching_exp, status) VALUES (2001, ?, ?, ?, ?, 'BSIT', ?, 0, 'Active')");
        $email = 'demo.instructor@gable.local'; $first = 'Demo'; $last = 'Instructor';
        $stmt->bind_param('sssss', $email, $first, $last, $college, $hash);
        $stmt->execute();
        $instructorId = (int)$stmt->insert_id;
        $stmt->close();
        echo "Created instructor 2001\n";
    }
    if (!find_id($db, 'SELECT assignment_id FROM teaching_assignments WHERE instructor_id = ? LIMIT 1', (string)$instructorId)) {
        $stmt = $db->prepare("INSERT INTO teaching_assignments (instructor_id, subject_name, section, assignment_type) VALUES (?, ?, 'BSIT 4Z', 'Regular')");
        foreach (['Capstone Project 2', 'Systems Integration and Architecture'] as $subject) {
            $stmt->bind_param('is', $instructorId, $subject);
            $stmt->execute();
        }
        $stmt->close();
        echo "Assigned instructor 2001 to BSIT 4Z\n";
    }

    // Students: five in BSIT 4Z (enough for the mood analytics privacy rule) and one in BSIT 3A
    $students = [
        [3001, 'Ana',  'Reyes',  4, 'Z'], [3002, 'Ben',  'Santos', 4, 'Z'],
        [3003, 'Cara', 'Lim',    4, 'Z'], [3004, 'Dan',  'Cruz',   4, 'Z'],
        [3005, 'Eli',  'Ramos',  4, 'Z'], [3006, 'Fay',  'Torres', 3, 'A'],
    ];
    $stmt = $db->prepare("INSERT INTO student (student_number, institutional_email, first_name, last_name, college, program, year_level, block, password, status) VALUES (?, ?, ?, ?, ?, 'BSIT', ?, ?, ?, 'Active')");
    foreach ($students as [$number, $first, $last, $year, $block]) {
        if (find_id($db, 'SELECT student_id FROM student WHERE student_number = ?', (string)$number)) continue;
        $email = "demo.s{$number}@gable.local";
        $stmt->bind_param('issssiss', $number, $email, $first, $last, $college, $year, $block, $hash);
        $stmt->execute();
        echo "Created student $number\n";
    }
    $stmt->close();

    echo "\nDone. Demo logins (password for all: " . DEMO_PASSWORD . "):\n";
    echo "  admin       1001\n  instructor  2001\n  students    3001 to 3006\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Seed failed: ' . $e->getMessage() . "\n");
    exit(1);
}
