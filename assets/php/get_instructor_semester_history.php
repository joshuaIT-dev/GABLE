<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__.'/config.php';

$instructor=(int)($_SESSION['instructor'] ?? $_SESSION['instructor_id'] ?? 0);
if (!$instructor) { http_response_code(401); echo json_encode(['success'=>false,'message'=>'Please sign in.']); exit; }
try {
    $db=getConnection();
    session_write_close();
    $stmt=$db->prepare('SELECT h.semester_id,h.college,h.teaching_exp,h.level_num,h.level_name,h.grade,h.course_alignment,
            h.rank_overall,h.overall_total,h.rank_college,h.college_total,sem.label,sem.started_at,sem.closed_at
        FROM instructor_semester_history h JOIN student_xp_semesters sem ON sem.semester_id=h.semester_id
        WHERE h.instructor_id=? ORDER BY h.semester_id DESC');
    $stmt->bind_param('i',$instructor); $stmt->execute();
    echo json_encode(['success'=>true,'semesters'=>$stmt->get_result()->fetch_all(MYSQLI_ASSOC)],JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    error_log('instructor_semester_history: '.$e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Could not load your teaching history.']);
}