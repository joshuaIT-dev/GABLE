<?php
/**
 * Grade locking for the semester close workflow.
 * An instructor is locked while a close request is open, they have confirmed,
 * and nothing of theirs is waiting for grading.
 * On a database error these functions allow the action and log it, so a
 * problem here can never stop grading by accident.
 */

function grades_locked_for_instructor(mysqli $db, int $instructorId): bool {
    if ($instructorId <= 0) return false;
    try {
        $row = $db->query(
            "SELECT c.request_id
             FROM semester_close_requests r
             JOIN semester_close_confirmations c ON c.request_id = r.request_id
             WHERE r.status = 'open' AND c.instructor_id = $instructorId AND c.confirmed_at IS NOT NULL
             LIMIT 1"
        )->fetch_assoc();
        if (!$row) return false;

        $pending = (int)$db->query(
            "SELECT COUNT(*) AS n FROM quiz_idsubmissions s
             JOIN quizzes q ON q.quiz_id = s.quiz_id
             WHERE q.instructor_id = $instructorId AND s.status = 'pending_review'"
        )->fetch_assoc()['n'];

        if ($pending > 0) {   // new work arrived: the confirmation no longer holds
            $rid = (int)$row['request_id'];
            $db->query("UPDATE semester_close_confirmations SET confirmed_at = NULL, revoked_at = NOW()
                        WHERE request_id = $rid AND instructor_id = $instructorId");
            return false;
        }
        return true;
    } catch (Throwable $e) {
        error_log('Grade lock check failed: ' . $e->getMessage());
        return false;
    }
}

function grades_locked_for_quiz(mysqli $db, int $quizId): bool {
    try {
        $r = $db->query('SELECT instructor_id FROM quizzes WHERE quiz_id = ' . (int)$quizId)->fetch_assoc();
        return $r ? grades_locked_for_instructor($db, (int)$r['instructor_id']) : false;
    } catch (Throwable $e) {
        error_log('Grade lock check failed: ' . $e->getMessage());
        return false;
    }
}

function grades_locked_for_submission(mysqli $db, int $submissionId): bool {
    try {
        $r = $db->query('SELECT q.instructor_id FROM quiz_idsubmissions s
                         JOIN quizzes q ON q.quiz_id = s.quiz_id
                         WHERE s.submission_id = ' . (int)$submissionId)->fetch_assoc();
        return $r ? grades_locked_for_instructor($db, (int)$r['instructor_id']) : false;
    } catch (Throwable $e) {
        error_log('Grade lock check failed: ' . $e->getMessage());
        return false;
    }
}

/** Sends a 423 JSON response and stops, when $locked is true. */
function grades_block_if_locked(bool $locked, string $message = 'Grades are finalized for this semester. Withdraw your confirmation first if you need to make a change.'): void {
    if (!$locked) return;
    http_response_code(423);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'locked' => true, 'message' => $message]);
    exit;
}