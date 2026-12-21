<?php
session_start();
header('Content-Type: application/json');
header('Cache-Control: no-store');
date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/platform_guard.php';   // student_section_code()

const MOOD_MIN_GROUP       = 3;     // groups with fewer responders are hidden
const MOOD_FLAG_STREAK     = 3;     // consecutive bad / very bad check-ins
const MOOD_SEM_REMIND_DAYS = 150;   // suggest a new semester after ~5 months
const FOLLOWUP_STATUSES    = ['new', 'contacted', 'referred', 'resolved'];

$adminId = (int)($_SESSION['admin'] ?? $_SESSION['admin_id'] ?? 0);
if (!$adminId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Admin session not found.']);
    exit;
}

function mood_norm(string $s): string {
    return strtolower(preg_replace('/^section\s+/i', '', trim($s)));
}
/** Admin display name for a section, e.g. "BSIT 3A". Falls back to the old code if a part is missing. */
function mood_section_label(array $r): string {
    $program = trim((string)($r['program'] ?? ''));
    $year    = trim((string)($r['year_level'] ?? ''));
    $block   = trim((string)($r['block'] ?? ''));
    if ($program === '' || $program === '0' || $year === '' || $year === '0' || $block === '') {
        return student_section_code($r);
    }
    return $program . ' ' . $year . $block;
}
function fail(int $code, string $msg): void {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}
function mood_current_semester(mysqli $db): array {
    $q = 'SELECT * FROM mood_semesters WHERE ended_at IS NULL ORDER BY semester_id DESC LIMIT 1';
    $r = $db->query($q)->fetch_assoc();
    if ($r) return $r;
    $db->query("INSERT INTO mood_semesters (label, started_at) VALUES ('Current semester', '2000-01-01 00:00:00')");
    return $db->query($q)->fetch_assoc();
}

try {
    $db = getConnection();
    $db->set_charset('utf8mb4');
    $current = mood_current_semester($db);

    /* ---------- POST ---------- */
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) fail(415, 'JSON request required.');
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $action = $in['action'] ?? '';

        if ($action === 'update_followup') {
            $sid    = (int)($in['student_id'] ?? 0);
            $status = (string)($in['status'] ?? '');
            $note   = mb_substr(trim((string)($in['note'] ?? '')), 0, 500);
            if ($sid <= 0 || !in_array($status, FOLLOWUP_STATUSES, true)) fail(422, 'Invalid follow-up data.');

            $chk = $db->prepare('SELECT student_id FROM student WHERE student_id = ?');
            $chk->bind_param('i', $sid);
            $chk->execute();
            if (!$chk->get_result()->fetch_assoc()) fail(404, 'Student not found.');
            $chk->close();

            $stmt = $db->prepare(
                "INSERT INTO student_wellbeing_followups (student_id, status, note, updated_by, resolved_at)
                 VALUES (?, ?, ?, ?, IF(? = 'resolved', NOW(), NULL))
                 ON DUPLICATE KEY UPDATE status = VALUES(status), note = VALUES(note),
                                         updated_by = VALUES(updated_by), resolved_at = VALUES(resolved_at)"
            );
            $stmt->bind_param('issis', $sid, $status, $note, $adminId, $status);
            $stmt->execute();
            $stmt->close();
            echo json_encode(['success' => true]);
            exit;
        }

        if ($action === 'start_semester') fail(409, 'Use the semester close request so instructors can finalize grades first.');
        fail(400, 'Unknown action.');
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') fail(405, 'Method not allowed.');

    /* ---------- GET ---------- */
    $semesters = $db->query('SELECT semester_id, label, started_at, ended_at FROM mood_semesters ORDER BY semester_id DESC')
                    ->fetch_all(MYSQLI_ASSOC);
    $sel = $current;
    $reqId = (int)($_GET['semester'] ?? 0);
    foreach ($semesters as $s) if ((int)$s['semester_id'] === $reqId) $sel = $s;
    $isCurrent = $sel['ended_at'] === null;
    $start = $sel['started_at'];
    $end   = $sel['ended_at'];
    $days  = (int)floor((time() - strtotime($start)) / 86400);

    $fCollege = trim((string)($_GET['college'] ?? ''));
    $fSection = mood_norm((string)($_GET['section'] ?? ''));

    // Enrolment (also builds the dropdown options, unfiltered)
    $optColleges = []; $optSections = [];
    $enrolled = []; $collegeEnrolled = []; $activeTotal = 0;
    $res = $db->query("SELECT college, program, year_level, block FROM student WHERE status = 'Active'");
    foreach ($res->fetch_all(MYSQLI_ASSOC) as $r) {
        $code = mood_section_label($r);
        $key  = mood_norm($code);
        $college = trim((string)$r['college']) ?: 'Unassigned';
        $optColleges[$college] = true;
        $optSections[$key] ??= ['section' => $code, 'college' => $college];
        if ($fCollege !== '' && $college !== $fCollege) continue;
        if ($fSection !== '' && $key !== $fSection) continue;
        $enrolled[$key] ??= ['section' => $code, 'college' => $college, 'program' => trim((string)$r['program']), 'enrolled' => 0];
        $enrolled[$key]['enrolled']++;
        $collegeEnrolled[$college] = ($collegeEnrolled[$college] ?? 0) + 1;
        $activeTotal++;
    }
    ksort($optColleges);
    uasort($optSections, fn($a, $b) => [$a['college'], $a['section']] <=> [$b['college'], $b['section']]);

    // Check-ins inside the selected semester
    $sql = "SELECT c.student_id, c.mood, c.created_at,
                   s.student_number, s.institutional_email, s.first_name, s.last_name,
                   s.college, s.program, s.year_level, s.block
            FROM student_mood_checkins c
            JOIN student s ON s.student_id = c.student_id
            WHERE c.created_at >= ? " . ($end ? 'AND c.created_at < ? ' : '') . "AND s.status = 'Active'
            ORDER BY c.created_at DESC";
    $stmt = $db->prepare($sql);
    $params = $end ? [$start, $end] : [$start];
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $endTs = $end ? strtotime($end) : time();
    $weeks = [];
    for ($i = 3; $i >= 0; $i--) $weeks[] = date('Y-m-d', strtotime('monday this week -' . $i . ' weeks', $endTs));

    $sec = []; $col = []; $students = [];
    $totalSum = 0; $totalN = 0;
    foreach ($rows as $r) {
        $key = mood_norm(mood_section_label($r));
        $college = trim((string)$r['college']) ?: 'Unassigned';
        if ($fCollege !== '' && $college !== $fCollege) continue;
        if ($fSection !== '' && $key !== $fSection) continue;

        $sid = (int)$r['student_id']; $m = (int)$r['mood'];
        $wk  = date('Y-m-d', strtotime('monday this week', strtotime($r['created_at'])));

        $sec[$key] ??= ['students' => [], 'responses' => 0, 'sum' => 0, 'dist' => [1=>0,2=>0,3=>0,4=>0,5=>0], 'wk' => []];
        $sec[$key]['students'][$sid] = true;
        $sec[$key]['responses']++; $sec[$key]['sum'] += $m; $sec[$key]['dist'][$m]++;
        $sec[$key]['wk'][$wk]['sum'] = ($sec[$key]['wk'][$wk]['sum'] ?? 0) + $m;
        $sec[$key]['wk'][$wk]['n']   = ($sec[$key]['wk'][$wk]['n'] ?? 0) + 1;

        $col[$college] ??= ['students' => [], 'responses' => 0, 'sum' => 0];
        $col[$college]['students'][$sid] = true;
        $col[$college]['responses']++; $col[$college]['sum'] += $m;

        $totalSum += $m; $totalN++;
        $students[$sid] ??= [
            'student_number' => $r['student_number'], 'email' => $r['institutional_email'],
            'name' => trim($r['first_name'] . ' ' . $r['last_name']),
            'college' => $college, 'section' => mood_section_label($r),
            'last_at' => $r['created_at'], 'moods' => [],
        ];
        $students[$sid]['moods'][] = $m;   // newest first
    }

    // Sections
    uasort($enrolled, fn($a, $b) => [$a['college'], $a['section']] <=> [$b['college'], $b['section']]);
    $sections = [];
    foreach ($enrolled as $key => $e) {
        $s = $sec[$key] ?? null;
        $responded = $s ? count($s['students']) : 0;
        $row = ['section' => $e['section'], 'college' => $e['college'], 'program' => $e['program'],
                'enrolled' => $e['enrolled'], 'responded' => $responded, 'hidden' => false];
        if ($responded > 0 && $responded < MOOD_MIN_GROUP) {
            $row['hidden'] = true;
        } elseif ($responded >= MOOD_MIN_GROUP) {
            $trend = [];
            foreach ($weeks as $w) {
                $n = $s['wk'][$w]['n'] ?? 0;
                $trend[] = ['week' => $w, 'avg' => $n ? round($s['wk'][$w]['sum'] / $n, 1) : null];
            }
            $row += ['responses' => $s['responses'], 'avg_mood' => round($s['sum'] / $s['responses'], 1),
                     'distribution' => array_values($s['dist']), 'trend' => $trend];
        }
        $sections[] = $row;
    }

    // Colleges
    ksort($collegeEnrolled);
    $colleges = [];
    foreach ($collegeEnrolled as $name => $enr) {
        $c = $col[$name] ?? null;
        $responded = $c ? count($c['students']) : 0;
        $row = ['college' => $name, 'enrolled' => $enr, 'responded' => $responded, 'hidden' => false];
        if ($responded > 0 && $responded < MOOD_MIN_GROUP) $row['hidden'] = true;
        elseif ($responded >= MOOD_MIN_GROUP) $row += ['responses' => $c['responses'], 'avg_mood' => round($c['sum'] / $c['responses'], 1)];
        $colleges[] = $row;
    }

    // Mood vs. quiz performance (scores from the same semester)
    $correlation = [];
    if ($students) {
        $in = implode(',', array_map('intval', array_keys($students)));
        $sql = "SELECT student_id, AVG(score) AS a FROM quiz_idsubmissions
                WHERE status IN ('submitted','graded') AND score IS NOT NULL
                  AND submitted_at >= ? " . ($end ? 'AND submitted_at < ? ' : '') . "AND student_id IN ($in)
                GROUP BY student_id";
        $stmt = $db->prepare($sql);
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
        $stmt->execute();
        $b = ['low' => [], 'mid' => [], 'high' => []];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
            $mm = $students[(int)$r['student_id']]['moods'];
            $avg = array_sum($mm) / count($mm);
            $b[$avg <= 2.5 ? 'low' : ($avg <= 3.5 ? 'mid' : 'high')][] = (float)$r['a'];
        }
        $stmt->close();
        $labels = ['low' => 'Mostly bad moods', 'mid' => 'Mixed / okay', 'high' => 'Mostly good moods'];
        foreach ($b as $k => $scores) {
            $n = count($scores);
            $correlation[] = ['label' => $labels[$k], 'students' => $n, 'hidden' => $n < MOOD_MIN_GROUP,
                              'avg_score' => $n >= MOOD_MIN_GROUP ? round(array_sum($scores) / $n) : null];
        }
    }

    // Follow-up list
    $candidates = [];
    foreach ($students as $sid => $st) {
        $recent = array_slice($st['moods'], 0, MOOD_FLAG_STREAK);
        if (count($recent) === MOOD_FLAG_STREAK && max($recent) <= 2) $candidates[$sid] = $st + ['recent' => $recent];
    }
    $followups = [];
    if ($isCurrent && $candidates) {
        $in = implode(',', array_map('intval', array_keys($candidates)));
        $res = $db->query("SELECT student_id, status, note, updated_at, resolved_at
                           FROM student_wellbeing_followups WHERE student_id IN ($in)");
        foreach ($res->fetch_all(MYSQLI_ASSOC) as $f) $followups[(int)$f['student_id']] = $f;
    }
    $flagged = []; $resolvedCount = 0;
    foreach ($candidates as $sid => $st) {
        $base = ['student_id' => $sid, 'student_number' => $st['student_number'], 'name' => $st['name'],
                 'email' => $st['email'], 'college' => $st['college'], 'section' => $st['section'],
                 'last_at' => $st['last_at'], 'recent' => $st['recent']];
        if (!$isCurrent) { $flagged[] = $base + ['status' => null, 'note' => '']; continue; }

        $f = $followups[$sid] ?? null;
        if ($f && $f['updated_at'] < $start) $f = null;   // handled in an earlier semester
        $status = $f['status'] ?? 'new';
        if ($status === 'resolved') {
            if ($f['resolved_at'] && $st['last_at'] <= $f['resolved_at']) { $resolvedCount++; continue; }
            $status = 'new';   // new low check-ins since it was resolved
        }
        $flagged[] = $base + ['status' => $status, 'note' => $f['note'] ?? ''];
    }
    usort($flagged, fn($a, $b) => strcmp($b['last_at'], $a['last_at']));

    $respondedStudents = count($students);
    $avgHidden = $respondedStudents > 0 && $respondedStudents < MOOD_MIN_GROUP;

    echo json_encode([
        'success' => true, 'min_group' => MOOD_MIN_GROUP,
        'semester' => ['id' => (int)$sel['semester_id'], 'label' => $sel['label'], 'started_at' => $start,
                       'ended_at' => $end, 'is_current' => $isCurrent, 'days_running' => $days,
                       'suggest_new' => $isCurrent && $days >= MOOD_SEM_REMIND_DAYS],
        'semesters' => array_map(fn($s) => ['id' => (int)$s['semester_id'], 'label' => $s['label'],
                                            'started_at' => $s['started_at'], 'ended_at' => $s['ended_at']], $semesters),
        'options' => ['colleges' => array_keys($optColleges), 'sections' => array_values($optSections)],
        'overall' => [
            'responses' => $totalN,
            'avg_mood' => ($totalN && !$avgHidden) ? round($totalSum / $totalN, 1) : null,
            'avg_hidden' => $avgHidden,
            'students' => $respondedStudents, 'active_students' => $activeTotal,
            'participation_pct' => $activeTotal ? (int)round($respondedStudents / $activeTotal * 100) : 0,
            'flagged_count' => count($flagged), 'resolved_count' => $resolvedCount,
        ],
        'colleges' => $colleges, 'sections' => $sections, 'correlation' => $correlation, 'flagged' => $flagged,
    ]);
} catch (Throwable $e) {
    if (isset($db) && $db instanceof mysqli) { try { $db->rollback(); } catch (Throwable $x) {} }
    error_log('Admin mood: ' . $e->getMessage());
    fail(500, 'Could not load mood summary.');
}