<?php
require 'config.php';
session_start();
require_once __DIR__ . '/platform_guard.php';
platform_block_students_if_maintenance();
header('Content-Type: application/json');

$studentId = $_SESSION['student'] ?? $_SESSION['student_id'] ?? null;
if (!$studentId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

try {
    $conn = getConnection();
    $stmt = $conn->prepare("
        SELECT ta.assignment_id, ta.subject_name, ta.section,
               CONCAT(i.first_name, ' ', i.last_name) AS instructor_name
        FROM student s
        INNER JOIN teaching_assignments ta
            ON TRIM(ta.section) COLLATE utf8mb4_general_ci =
               CONCAT(s.program, ' ', s.year_level, s.block) COLLATE utf8mb4_general_ci
        INNER JOIN instructor i ON i.instructor_id = ta.instructor_id
        WHERE s.student_id = ?
        ORDER BY ta.subject_name
    ");
    if (!$stmt) throw new Exception($conn->error);
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    echo json_encode(['success' => true, 'subjects' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC)]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to load subjects.']);
}