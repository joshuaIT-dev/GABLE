<?php
session_start();
header('Content-Type: application/json');
require_once 'config.php';

function reply(int $code, array $body): void { http_response_code($code); echo json_encode($body); exit; }

$instructorId = $_SESSION['instructor'] ?? $_SESSION['instructor_id'] ?? null;
if (!$instructorId) reply(401, ['success' => false, 'message' => 'Please log in again.']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0)
    reply(405, ['success' => false, 'message' => 'JSON POST required.']);

$input = json_decode(file_get_contents('php://input'), true);
$id = (int)($input['submission_id'] ?? 0);

try {
    $conn = getConnection();
    $conn->begin_transaction();
    $stmt = $conn->prepare("
        SELECT qs.student_id, qs.quiz_id, qs.status, qs.approved_at, q.title, q.subject,
               CONCAT(i.first_name, ' ', i.last_name) AS instructor_name
        FROM quiz_idsubmissions qs
        JOIN quizzes q ON q.quiz_id = qs.quiz_id
        JOIN instructor i ON i.instructor_id = q.instructor_id
        WHERE qs.submission_id = ? AND q.instructor_id = ?
        FOR UPDATE");
    $stmt->bind_param('ii', $id, $instructorId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) { $conn->rollback(); reply(404, ['success' => false, 'message' => 'Submission not found.']); }
    if ($row['status'] !== 'graded') { $conn->rollback(); reply(409, ['success' => false, 'message' => 'Finish grading first.']); }

    if ($row['approved_at'] === null) {
        $stmt = $conn->prepare('UPDATE quiz_idsubmissions SET approved_at = NOW() WHERE submission_id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();

        $title = 'Quiz result released';
        $message = "{$row['instructor_name']} approved your score for \"{$row['title']}\" ({$row['subject']}).";
        $stmt = $conn->prepare('INSERT INTO student_system_notifications (student_id, quiz_id, title, message) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('iiss', $row['student_id'], $row['quiz_id'], $title, $message);
        $stmt->execute();
    }
    $conn->commit();
    reply(200, ['success' => true]);
} catch (Throwable $e) {
    if (isset($conn)) $conn->rollback();
    error_log($e->getMessage());
    reply(500, ['success' => false, 'message' => 'Failed to approve grade.']);
}