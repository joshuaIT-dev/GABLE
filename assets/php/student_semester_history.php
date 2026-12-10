<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__.'/config.php';

$student=(int)($_SESSION['student'] ?? $_SESSION['student_id'] ?? 0);
if (!$student) { http_response_code(401); echo json_encode(['success'=>false,'message'=>'Please sign in.']); exit; }
try {
    $db=getConnection();
    session_write_close();
    $stmt=$db->prepare('SELECT h.semester_id,h.section,h.college,h.semester_xp,h.level_num,h.level_name,h.avg_score,h.attempts,
            h.rank_section,h.section_total,h.rank_college,h.college_total,sem.label,sem.started_at,sem.closed_at
        FROM student_semester_history h JOIN student_xp_semesters sem ON sem.semester_id=h.semester_id
        WHERE h.student_id=? ORDER BY h.semester_id DESC');
    $stmt->bind_param('i',$student); $stmt->execute();
    $semesters=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt=$db->prepare('SELECT semester_id,subject,avg_score,attempts,rank_in_subject,subject_total
        FROM student_semester_subject_rank WHERE student_id=? ORDER BY subject');
    $stmt->bind_param('i',$student); $stmt->execute();
    $subjects=[];
    foreach ($stmt->get_result() as $r) $subjects[(int)$r['semester_id']][]=$r;
    foreach ($semesters as &$s) $s['subjects']=$subjects[(int)$s['semester_id']]??[];
    unset($s);
    echo json_encode(['success'=>true,'semesters'=>$semesters],JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    error_log('student_semester_history: '.$e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Could not load your semester history.']);
}