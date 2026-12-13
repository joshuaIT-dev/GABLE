<?php
/**
 * DEV ONLY - fills the leaderboards with demo quiz results (for testing and screenshots).
 *
 *   1. php tools\seed_demo.php          (creates the base demo accounts)
 *   2. php tools\seed_leaderboard.php   (this file)
 *
 * Adds 2 more instructors and 6 more students, 12 demo quizzes, and one result per student
 * per quiz, then syncs levels. Safe to run again: anything that already exists is skipped.
 * Never run this against a real database.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../assets/php/config.php';
require_once __DIR__ . '/../assets/php/powerup_service.php';

const DEMO_PASSWORD = 'Demo#2026';
$college = 'College of Information Technology & Computer Studies';
$db = getConnection();
$db->set_charset('utf8mb4');
$hash = password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT);

function demo_questions(string $subject, int $count = 10): array {
    $questions = [];
    for ($i = 1; $i <= $count; $i++) {
        $questions[] = ['type' => 'mc', 'text' => "$subject: demo question $i",
                        'choices' => ['Option A', 'Option B', 'Option C', 'Option D'], 'correct' => $i % 4];
    }
    return $questions;
}

try {
    if (!pu_row($db, 'SELECT instructor_id FROM instructor WHERE instructor_number = 2001')) {
        fwrite(STDERR, "Run tools\\seed_demo.php first.\n");
        exit(1);
    }

    /* ---- instructors (teaching EXP, letter rank and alignment feed the admin leaderboard) ---- */
    $teachers = [
        2001 => ['exp' => 1250, 'grade' => 'A', 'align' => 92],
        2002 => ['first' => 'Maria', 'last' => 'Lopez', 'program' => 'BSIT', 'exp' => 720, 'grade' => 'B', 'align' => 84,
                 'subject' => 'Web Development', 'section' => 'BSIT 3A'],
        2003 => ['first' => 'Jose', 'last' => 'Mendoza', 'program' => 'BSCS', 'exp' => 2400, 'grade' => 'S', 'align' => 96,
                 'subject' => 'Data Structures', 'section' => 'BSCS 2A'],
    ];
    $instructorId = [];
    foreach ($teachers as $number => $t) {
        $row = pu_row($db, 'SELECT instructor_id FROM instructor WHERE instructor_number = ?', [$number]);
        if (!$row) {
            $stmt = pu_query($db, "INSERT INTO instructor (instructor_number, institutional_email, first_name, last_name, college, program, password, teaching_exp, status) VALUES (?, ?, ?, ?, ?, ?, ?, 0, 'Active')",
                [$number, "demo.i{$number}@gable.local", $t['first'], $t['last'], $college, $t['program'], $hash]);
            $row = ['instructor_id' => $stmt->insert_id];
            pu_query($db, "INSERT INTO teaching_assignments (instructor_id, subject_name, section, assignment_type) VALUES (?, ?, ?, 'Regular')",
                [$row['instructor_id'], $t['subject'], $t['section']]);
            echo "Created instructor $number\n";
        }
        $instructorId[$number] = (int)$row['instructor_id'];
        pu_query($db, 'UPDATE instructor SET teaching_exp = ?, grade = ?, course_alignment = ?, evaluation_updated_at = NOW() WHERE instructor_id = ?',
            [$t['exp'], $t['grade'], $t['align'], $instructorId[$number]]);
    }

    /* ---- students: skill is how likely each answer is correct ---- */
    $skill = [3001 => .95, 3002 => .85, 3003 => .75, 3004 => .65, 3005 => .55, 3006 => .90];
    $extra = [
        [3007, 'Gina', 'Alvarez',     4, 'Z', 'BSIT', .80], [3008, 'Hugo', 'Bautista', 4, 'Z', 'BSIT', .60],
        [3009, 'Ivy',  'Castro',      3, 'A', 'BSIT', .70], [3010, 'Jun',  'Dizon',    3, 'A', 'BSIT', .88],
        [3011, 'Kai',  'Evangelista', 2, 'A', 'BSCS', .78], [3012, 'Lea',  'Flores',   2, 'A', 'BSCS', .92],
    ];
    foreach ($extra as [$number, $first, $last, $year, $block, $program, $level]) {
        $skill[$number] = $level;
        if (pu_row($db, 'SELECT student_id FROM student WHERE student_number = ?', [$number])) continue;
        pu_query($db, "INSERT INTO student (student_number, institutional_email, first_name, last_name, college, program, year_level, block, password, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active')",
            [$number, "demo.s{$number}@gable.local", $first, $last, $college, $program, $year, $block, $hash]);
        echo "Created student $number\n";
    }

    /* ---- quizzes and results ---- */
    $plan = [
        'BSIT 4Z' => [2001, [['Capstone Project 2', 'Capstone Checkpoint 1', 120], ['Capstone Project 2', 'Capstone Checkpoint 2', 150],
                             ['Systems Integration and Architecture', 'Integration Basics', 180], ['Systems Integration and Architecture', 'API Design Quiz', 200]]],
        'BSIT 3A' => [2002, [['Web Development', 'HTML and CSS', 120], ['Web Development', 'JavaScript Basics', 150],
                             ['Web Development', 'PHP and MySQL', 180], ['Web Development', 'Final Practice', 200]]],
        'BSCS 2A' => [2003, [['Data Structures', 'Arrays and Lists', 120], ['Data Structures', 'Stacks and Queues', 150],
                             ['Data Structures', 'Trees', 180], ['Data Structures', 'Graphs', 200]]],
    ];
    $made = 0;
    foreach ($plan as $section => [$teacher, $quizzes]) {
        $members = pu_query($db, "SELECT student_id, student_number FROM student WHERE CONCAT(TRIM(program), ' ', year_level, TRIM(block)) = ?", [$section])
            ->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($quizzes as [$subject, $title, $xp]) {
            $questions = demo_questions($subject);
            $quiz = pu_row($db, 'SELECT quiz_id FROM quizzes WHERE instructor_id = ? AND title = ?', [$instructorId[$teacher], $title]);
            if ($quiz) {
                $quizId = (int)$quiz['quiz_id'];
            } else {
                $stmt = pu_query($db, "INSERT INTO quizzes (instructor_id, title, subject, section, mode, quiz_type, due_date, time_limit, xp_reward, instructions, questions, status)
                    VALUES (?, ?, ?, ?, 'formal', 'Solo', DATE_ADD(CURDATE(), INTERVAL 30 DAY), 20, ?, 'Demo quiz for leaderboard screenshots.', ?, 'active')",
                    [$instructorId[$teacher], $title, $subject, $section, $xp, json_encode($questions, JSON_UNESCAPED_UNICODE)]);
                $quizId = (int)$stmt->insert_id;
            }
            foreach ($members as $m) {
                $studentId = (int)$m['student_id'];
                if (pu_row($db, 'SELECT submission_id FROM quiz_idsubmissions WHERE quiz_id = ? AND student_id = ?', [$quizId, $studentId])) continue;
                $ability = $skill[(int)$m['student_number']] ?? 0.7;
                $answers = []; $right = 0;
                foreach ($questions as $i => $q) {
                    $ok = (crc32($m['student_number'] . '-' . $quizId . '-' . $i) % 100) < $ability * 100;
                    $right += $ok ? 1 : 0;
                    $answers[] = ['questionIndex' => $i, 'type' => 'mc', 'question' => $q['text'],
                                  'answer' => $ok ? $q['correct'] : ($q['correct'] + 1) % 4, 'correct' => $ok, 'pending' => false];
                }
                $score  = round($right / count($questions) * 100);
                $earned = (int)round($xp * $right / count($questions));
                $when   = date('Y-m-d H:i:s', time() - ((crc32($m['student_number'] . $quizId) % 20) + 1) * 86400);
                $stmt = pu_query($db, "INSERT INTO quiz_idsubmissions (quiz_id, student_id, answers, score, xp_earned, status, submitted_at) VALUES (?, ?, ?, ?, ?, 'submitted', ?)",
                    [$quizId, $studentId, json_encode($answers), $score, $earned, $when]);
                $submissionId = (int)$stmt->insert_id;
                pu_query($db, 'INSERT INTO quiz_submission_snapshots (submission_id, snapshot_json) VALUES (?, ?)',
                    [$submissionId, json_encode(['title' => $title, 'subject' => $subject, 'section' => $section, 'xp_reward' => $xp, 'questions' => $questions])]);
                pu_query($db, 'INSERT INTO student_xp_awards (submission_id, student_id, base_xp, multiplier, crown_bonus, final_xp) VALUES (?, ?, ?, 1, 0, ?)',
                    [$submissionId, $studentId, $earned, $earned]);
                $made++;
            }
        }
    }
    echo "Created $made quiz results.\n";

    /* ---- results hidden by an old semester cutoff would leave the leaderboards empty ---- */
    $cut = (int)pu_row($db, 'SELECT submission_cutoff AS c FROM current_xp_semester')['c'];
    $total = (int)pu_row($db, 'SELECT COUNT(*) AS n FROM quiz_idsubmissions')['n'];
    $visible = (int)pu_row($db, "SELECT COUNT(*) AS n FROM quiz_idsubmissions WHERE submission_id > $cut")['n'];
    if ($visible < $total) {
        echo "\nWARNING: the open semester hides " . ($total - $visible) . " of $total results (submission cutoff = $cut).\n"
           . "The leaderboards will look empty. Run this in phpMyAdmin, then run the script again:\n"
           . "  UPDATE student_xp_semesters SET submission_cutoff = 0, redemption_cutoff = 0, use_cutoff = 0 WHERE closed_at IS NULL;\n";
    }

    /* ---- sync levels and power-up grants, as the student dashboard would ---- */
    foreach (pu_query($db, 'SELECT student_id FROM student WHERE student_number BETWEEN 3001 AND 3012')->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
        $db->begin_transaction();
        pu_lock($db, (int)$r['student_id']);
        pu_sync($db, (int)$r['student_id']);
        $db->commit();
    }

    echo "\nStudent leaderboard preview:\n";
    $result = $db->query("SELECT s.student_number, CONCAT(s.first_name, ' ', s.last_name) AS name, CONCAT(s.program, ' ', s.year_level, s.block) AS section, x.semester_xp
        FROM student s JOIN current_student_xp x ON x.student_id = s.student_id
        WHERE s.student_number BETWEEN 3001 AND 3012 ORDER BY x.semester_xp DESC");
    $rank = 0;
    foreach ($result as $row) {
        printf("  #%-2d %-20s %-8s %5d XP\n", ++$rank, $row['name'], $row['section'], $row['semester_xp']);
    }
    echo "\nLogins (password for all: " . DEMO_PASSWORD . "): instructors 2001-2003, students 3001-3012.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Seed failed: ' . $e->getMessage() . "\n");
    exit(1);
}
