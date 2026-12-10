<?php
//MOOD CHECK-IN API
session_start();
header('Content-Type: application/json');
header('Cache-Control: no-store');
date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/platform_guard.php';
require_once __DIR__ . '/powerup_service.php';
platform_block_students_if_maintenance();

const MOOD_PASS_SCORE      = 75;  // quiz check-in appears when score <= this
const MOOD_WEEKLY_MIN_DAYS = 3;   // login check-ins needed in a week
const MOOD_WEEKLY_XP       = 25;  // one-time XP per week

$student = (int)($_SESSION['student'] ?? $_SESSION['student_id'] ?? 0);
if (!$student) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please sign in.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
    http_response_code(415);
    echo json_encode(['success' => false, 'message' => 'JSON request required.']);
    exit;
}

$db = null;
try {
    $db = getConnection();
    session_write_close();
    $db->begin_transaction();
    pu_lock($db, $student);              // serializes requests per student

    $today     = date('Y-m-d');
    $weekStart = date('Y-m-d', strtotime('monday this week'));
    $weekEnd   = date('Y-m-d', strtotime($weekStart . ' +6 days'));

    $weekInfo = function () use ($db, $student, $weekStart, $weekEnd) {
        $c = pu_row($db,
            "SELECT COUNT(DISTINCT login_date) AS days FROM student_mood_checkins
             WHERE student_id=? AND context='login' AND login_date BETWEEN ? AND ?",
            [$student, $weekStart, $weekEnd]);
        $r = pu_row($db,
            'SELECT xp_awarded FROM student_mood_weekly_rewards WHERE student_id=? AND week_start=?',
            [$student, $weekStart]);
        return [
            'days_this_week' => (int)($c['days'] ?? 0),
            'days_required'  => MOOD_WEEKLY_MIN_DAYS,
            'weekly_claimed' => (bool)$r,
        ];
    };

    /* ---------- GET: should the login popup show? ---------- */
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $done = pu_row($db,
            "SELECT checkin_id FROM student_mood_checkins
             WHERE student_id=? AND context='login' AND login_date=?",
            [$student, $today]);
        $db->commit();
        echo json_encode(['success' => true, 'needs_checkin' => !$done] + $weekInfo());
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('Method not allowed.', 405);
    }

    /* ---------- POST: save a check-in ---------- */
    $input   = json_decode(file_get_contents('php://input'), true) ?: [];
    $context = $input['context'] ?? '';
    $mood    = $input['mood'] ?? null;

    if (!in_array($context, ['login', 'quiz'], true)) {
        throw new RuntimeException('Invalid check-in type.', 422);
    }
    if (!is_numeric($mood) || (int)$mood < 1 || (int)$mood > 5) {
        throw new RuntimeException('Mood must be between 1 and 5.', 422);
    }
    $mood = (int)$mood;

    $saved    = false;
    $xpAwards = 0;

    if ($context === 'login') {
        $ins = pu_query($db,
            "INSERT IGNORE INTO student_mood_checkins(student_id,context,mood,login_date)
             VALUES (?,?,?,?)",
            [$student, 'login', $mood, $today]);
        $saved = $ins->affected_rows > 0;

        // Weekly reward: based on participation, never on which mood was chosen.
        $info = $weekInfo();
        if ($info['days_this_week'] >= MOOD_WEEKLY_MIN_DAYS && !$info['weekly_claimed']) {
            $rw = pu_query($db,
                'INSERT IGNORE INTO student_mood_weekly_rewards(student_id,week_start,xp_awarded)
                 VALUES (?,?,?)',
                [$student, $weekStart, MOOD_WEEKLY_XP]);
            if ($rw->affected_rows > 0) $xpAwards = MOOD_WEEKLY_XP;
        }
    } else {
        $submissionId = (int)($input['submission_id'] ?? 0);
        // Never trust the client's score: read it from the database.
        $sub = pu_row($db,
    'SELECT submission_id, quiz_id, score, status FROM quiz_idsubmissions
     WHERE submission_id=? AND student_id=?',
    [$submissionId, $student]);
if (!$sub) throw new RuntimeException('Submission not found.', 404);
if ($sub['status'] === 'pending_review') {
    throw new RuntimeException('This quiz has not been graded yet.', 422);
}
        $ins = pu_query($db,
            "INSERT IGNORE INTO student_mood_checkins
               (student_id,context,mood,quiz_id,submission_id,score_at_time)
             VALUES (?,?,?,?,?,?)",
            [$student, 'quiz', $mood, (int)$sub['quiz_id'], (int)$sub['submission_id'], $sub['score']]);
        $saved = $ins->affected_rows > 0;
    }

    $db->commit();
    echo json_encode([
        'success'    => true,
        'saved'      => $saved,       // false = already submitted earlier
        'xp_awarded' => $xpAwards,
    ] + $weekInfo());

} catch (Throwable $e) {
    if ($db) $db->rollback();
    $code = $e->getCode();
    $http = ($code >= 400 && $code <= 599) ? $code : 500;
    http_response_code($http);
    if ($http === 500) error_log('Mood: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $http === 500 ? 'Could not save your check-in. Please retry.' : $e->getMessage(),
    ]);
}