<?php
/** CHANGE SEMESTER BUTTON FROM ADMIN(MOOD) */

session_start();
header('Content-Type: application/json');
header('Cache-Control: no-store');
date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/config.php';

function sc_fail(int $code, string $msg): void {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}
function sc_json(array $d): void {
    echo json_encode(['success' => true] + $d);
    exit;
}
function sc_current_semester(mysqli $db, bool $lock = false): array {
    $q = 'SELECT * FROM mood_semesters WHERE ended_at IS NULL ORDER BY semester_id DESC LIMIT 1' . ($lock ? ' FOR UPDATE' : '');
    $r = $db->query($q)->fetch_assoc();
    if ($r) return $r;
    $db->query("INSERT INTO mood_semesters (label, started_at) VALUES ('Current semester', '2000-01-01 00:00:00')");
    return $db->query($q)->fetch_assoc();
}
function sc_open_request(mysqli $db, bool $lock = false): ?array {
    $q = "SELECT * FROM semester_close_requests WHERE status = 'open' ORDER BY request_id DESC LIMIT 1" . ($lock ? ' FOR UPDATE' : '');
    return $db->query($q)->fetch_assoc() ?: null;
}
/** instructor_id => number of submissions still waiting for grading */
function sc_pending_map(mysqli $db, array $ids): array {
    if (!$ids) return [];
    $in = implode(',', array_map('intval', $ids));
    $res = $db->query("SELECT q.instructor_id, COUNT(*) AS n
                       FROM quiz_idsubmissions s JOIN quizzes q ON q.quiz_id = s.quiz_id
                       WHERE s.status = 'pending_review' AND q.instructor_id IN ($in)
                       GROUP BY q.instructor_id");
    $map = [];
    foreach ($res->fetch_all(MYSQLI_ASSOC) as $r) $map[(int)$r['instructor_id']] = (int)$r['n'];
    return $map;
}
/** A confirmation no longer holds if new submissions are waiting for grading. */
function sc_revoke_stale(mysqli $db, int $rid): void {
    $res = $db->query("SELECT instructor_id FROM semester_close_confirmations WHERE request_id = $rid AND confirmed_at IS NOT NULL");
    $ids = array_map(fn($r) => (int)$r['instructor_id'], $res->fetch_all(MYSQLI_ASSOC));
    foreach (sc_pending_map($db, $ids) as $iid => $n) {
        if ($n > 0) $db->query("UPDATE semester_close_confirmations SET confirmed_at = NULL, revoked_at = NOW()
                                WHERE request_id = $rid AND instructor_id = " . (int)$iid);
    }
}

function sc_admin_status(mysqli $db): array {
    $sem = sc_current_semester($db);
    $out = ['semester' => ['id' => (int)$sem['semester_id'], 'label' => $sem['label'], 'started_at' => $sem['started_at']],
            'request' => null];
    $req = sc_open_request($db);
    if (!$req) return $out;
    $rid = (int)$req['request_id'];
    sc_revoke_stale($db, $rid);

    $rows = $db->query("SELECT c.instructor_id, c.confirmed_at, c.revoked_at,
                               CONCAT(i.first_name, ' ', i.last_name) AS name, i.college,
                               (SELECT COUNT(DISTINCT t.subject_name) FROM teaching_assignments t
                                 WHERE t.instructor_id = i.instructor_id) AS subjects
                        FROM semester_close_confirmations c
                        JOIN instructor i ON i.instructor_id = c.instructor_id
                        WHERE c.request_id = $rid AND i.status = 'Active'
                        ORDER BY i.last_name, i.first_name")->fetch_all(MYSQLI_ASSOC);
    $pend = sc_pending_map($db, array_column($rows, 'instructor_id'));
    $list = []; $confirmed = 0;
    foreach ($rows as $r) {
        $iid = (int)$r['instructor_id'];
        $done = $r['confirmed_at'] !== null;
        if ($done) $confirmed++;
        $list[] = ['instructor_id' => $iid, 'name' => trim($r['name']), 'college' => $r['college'],
                   'subjects' => (int)$r['subjects'], 'confirmed_at' => $r['confirmed_at'],
                   'revoked' => !$done && $r['revoked_at'] !== null, 'pending' => $pend[$iid] ?? 0];
    }
    usort($list, fn($a, $b) => [$a['confirmed_at'] !== null, $a['name']] <=> [$b['confirmed_at'] !== null, $b['name']]);
    $total = count($list);
    $out['request'] = [
        'id' => $rid, 'next_label' => $req['next_label'], 'message' => $req['message'], 'due_date' => $req['due_date'],
        'created_at' => $req['created_at'], 'last_reminded_at' => $req['last_reminded_at'],
        'total' => $total, 'confirmed' => $confirmed, 'all_confirmed' => $confirmed === $total,
        'overdue' => $req['due_date'] && $req['due_date'] < date('Y-m-d') && $confirmed < $total,
        'instructors' => $list,
    ];
    return $out;
}

function sc_instructor_status(mysqli $db, int $iid): array {
    $req = sc_open_request($db);
    if (!$req) return ['request' => null];
    $rid = (int)$req['request_id'];
    if (!$db->query("SELECT 1 FROM semester_close_confirmations WHERE request_id = $rid AND instructor_id = $iid")->fetch_assoc()) {
        return ['request' => null];
    }
    sc_revoke_stale($db, $rid);
    $row = $db->query("SELECT confirmed_at, revoked_at FROM semester_close_confirmations
                       WHERE request_id = $rid AND instructor_id = $iid")->fetch_assoc();
    $sem = sc_current_semester($db);
    $pending = sc_pending_map($db, [$iid])[$iid] ?? 0;

    $stmt = $db->prepare("SELECT COUNT(*) AS n FROM quiz_idsubmissions s JOIN quizzes q ON q.quiz_id = s.quiz_id
                          WHERE q.instructor_id = ? AND s.status IN ('submitted','graded') AND s.submitted_at >= ?");
    $stmt->bind_param('is', $iid, $sem['started_at']);
    $stmt->execute();
    $graded = (int)$stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();

    $done = $row['confirmed_at'] !== null;
    return ['request' => [
        'id' => $rid, 'message' => $req['message'], 'due_date' => $req['due_date'],
        'overdue' => $req['due_date'] && $req['due_date'] < date('Y-m-d') && !$done,
        'last_reminded_at' => $req['last_reminded_at'], 'semester_label' => $sem['label'],
        'next_label' => $req['next_label'], 'confirmed' => $done,
        'revoked' => !$done && $row['revoked_at'] !== null, 'pending' => $pending, 'graded' => $graded,
    ]];
}

try {
    $db = getConnection();
    $db->set_charset('utf8mb4');
    $adminId      = (int)($_SESSION['admin'] ?? $_SESSION['admin_id'] ?? 0);
    $instructorId = (int)($_SESSION['instructor'] ?? $_SESSION['instructor_id'] ?? 0);

    /* ---------- GET ---------- */
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $as = $_GET['as'] ?? '';
        if ($as === 'admin') {
            if (!$adminId) sc_fail(401, 'Admin session not found.');
            sc_json(sc_admin_status($db));
        }
        if ($as === 'instructor') {
            if (!$instructorId) sc_fail(401, 'Instructor session not found.');
            sc_json(sc_instructor_status($db, $instructorId));
        }
        sc_fail(400, 'Unknown view.');
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') sc_fail(405, 'Method not allowed.');
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) sc_fail(415, 'JSON request required.');
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $action = (string)($in['action'] ?? '');

    /* ---------- instructor confirms ---------- */
    if ($action === 'confirm') {
        if (!$instructorId) sc_fail(401, 'Instructor session not found.');
        $rid = (int)($in['request_id'] ?? 0);
        $db->begin_transaction();
        $req = sc_open_request($db, true);
        if (!$req || (int)$req['request_id'] !== $rid) { $db->rollback(); sc_fail(409, 'This request is no longer open.'); }
        if (!$db->query("SELECT 1 FROM semester_close_confirmations WHERE request_id = $rid AND instructor_id = $instructorId")->fetch_assoc()) {
            $db->rollback(); sc_fail(403, 'You are not part of this request.');
        }
        $pending = sc_pending_map($db, [$instructorId])[$instructorId] ?? 0;
        if ($pending > 0) {
            $db->rollback();
            sc_fail(409, "You still have $pending submission" . ($pending > 1 ? 's' : '') . ' waiting for grading.');
        }
        $db->query("UPDATE semester_close_confirmations SET confirmed_at = NOW(), revoked_at = NULL
                    WHERE request_id = $rid AND instructor_id = $instructorId");
        $db->commit();
        sc_json([]);
    }

     if ($action === 'withdraw') {
        if (!$instructorId) sc_fail(401, 'Instructor session not found.');
        $rid = (int)($in['request_id'] ?? 0);
        $req = sc_open_request($db);
        if (!$req || (int)$req['request_id'] !== $rid) sc_fail(409, 'This request is no longer open.');
        $db->query("UPDATE semester_close_confirmations SET confirmed_at = NULL, revoked_at = NULL
                    WHERE request_id = $rid AND instructor_id = $instructorId");
        sc_json([]);
    }

    /* ---------- admin actions ---------- */
    if (!$adminId) sc_fail(401, 'Admin session not found.');

    if ($action === 'request_close') {
        $nextLabel = mb_substr(trim((string)($in['next_label'] ?? '')), 0, 60);
        $message   = mb_substr(trim((string)($in['message'] ?? '')), 0, 500);
        $due       = trim((string)($in['due_date'] ?? ''));
        if ($due !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $due);
            if (!$d || $d->format('Y-m-d') !== $due) sc_fail(422, 'Invalid deadline date.');
        }
        $nextLabel = $nextLabel === '' ? null : $nextLabel;
        $message   = $message === '' ? null : $message;
        $due       = $due === '' ? null : $due;

        $db->begin_transaction();
        $sem = sc_current_semester($db, true);
        if (sc_open_request($db, true)) { $db->rollback(); sc_fail(409, 'A semester close request is already open.'); }
        $semId = (int)$sem['semester_id'];
        $stmt = $db->prepare('INSERT INTO semester_close_requests (semester_id, next_label, message, due_date, requested_by) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('isssi', $semId, $nextLabel, $message, $due, $adminId);
        $stmt->execute();
        $rid = (int)$stmt->insert_id;
        $stmt->close();
        $db->query("INSERT INTO semester_close_confirmations (request_id, instructor_id)
                    SELECT DISTINCT $rid, i.instructor_id FROM instructor i
                    JOIN teaching_assignments ta ON ta.instructor_id = i.instructor_id
                    WHERE i.status = 'Active'");
        $required = $db->affected_rows;
        $db->commit();
        sc_json(['request_id' => $rid, 'required' => $required]);
    }

    if ($action === 'remind') {
        $req = sc_open_request($db);
        if (!$req) sc_fail(409, 'There is no open request.');
        $db->query('UPDATE semester_close_requests SET last_reminded_at = NOW() WHERE request_id = ' . (int)$req['request_id']);
        sc_json([]);
    }

    if ($action === 'cancel') {
        $req = sc_open_request($db);
        if (!$req) sc_fail(409, 'There is no open request.');
        $db->query("UPDATE semester_close_requests SET status = 'cancelled', closed_at = NOW() WHERE request_id = " . (int)$req['request_id']);
        sc_json([]);
    }

    if ($action === 'start_semester') sc_fail(409, 'Use Settings, then Close a semester and restart student XP.');


    sc_fail(400, 'Unknown action.');
} catch (Throwable $e) {
    if (isset($db) && $db instanceof mysqli) { try { $db->rollback(); } catch (Throwable $x) {} }
    error_log('Semester close: ' . $e->getMessage());
    sc_fail(500, 'Could not process the semester close request.');
}