<?php
// semester_history_service.php - GABLE semester gate, history archive and instructor reset
require_once __DIR__.'/powerup_service.php';

function sem_level(int $xp): array {
    $names=[1=>'Rookie',2=>'Apprentice',3=>'Scholar',4=>'Battle Ready',5=>'Battle Veteran',6=>'Battle Master',7=>'Champion',8=>'GABLE Master'];
    $num=1;
    foreach (pu_levels() as $row) if ($xp>=$row[1]) $num=$row[0];
    return [$num,$names[$num]];
}
function sem_instructor_level(int $exp): array {
    $levels=[[0,1,'Novice'],[500,2,'Learner'],[1000,4,'Scholar'],[1600,6,'Expert'],[2200,8,'Master'],[3000,10,'Legend']];
    $cur=$levels[0];
    foreach ($levels as $l) if ($exp>=$l[0]) $cur=$l;
    return [$cur[1],$cur[2]];
}

/** Requires an open close request in which every active instructor has confirmed. */
function sem_close_gate(mysqli $db): int {
    $req=pu_row($db,"SELECT request_id FROM semester_close_requests WHERE status='open' ORDER BY request_id DESC LIMIT 1 FOR UPDATE");
    if (!$req) throw new RuntimeException('Ask instructors to confirm that grades are final first (Reports tab, Start new semester).',409);
    $rid=(int)$req['request_id'];
    $done=pu_query($db,'SELECT instructor_id FROM semester_close_confirmations WHERE request_id=? AND confirmed_at IS NOT NULL',[$rid])->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($done as $r) {   // a confirmation no longer holds if new work is waiting for grading
        $n=(int)pu_row($db,"SELECT COUNT(*) n FROM quiz_idsubmissions s JOIN quizzes q ON q.quiz_id=s.quiz_id WHERE q.instructor_id=? AND s.status='pending_review'",[(int)$r['instructor_id']])['n'];
        if ($n>0) pu_query($db,'UPDATE semester_close_confirmations SET confirmed_at=NULL,revoked_at=NOW() WHERE request_id=? AND instructor_id=?',[$rid,(int)$r['instructor_id']]);
    }
    $waiting=(int)pu_row($db,"SELECT COUNT(*) n FROM semester_close_confirmations c JOIN instructor i ON i.instructor_id=c.instructor_id WHERE c.request_id=? AND i.status='Active' AND c.confirmed_at IS NULL",[$rid])['n'];
    if ($waiting>0) throw new RuntimeException($waiting.' instructor'.($waiting>1?'s have':' has').' not confirmed that grades are final.',409);
    return $rid;
}
function sem_close_complete(mysqli $db,int $rid): void {
    pu_query($db,"UPDATE semester_close_requests SET status='completed',closed_at=NOW() WHERE request_id=?",[$rid]);
}

/** Writes levels and ranks for the semester that is about to close. Call before the reset. */
function sem_archive_history(mysqli $db,int $semesterId): void {
    foreach (['student_semester_history','student_semester_subject_rank','student_semester_powerups','instructor_semester_history'] as $table) {
        pu_query($db,"DELETE FROM $table WHERE semester_id=?",[$semesterId]);
    }
    $cut='(SELECT submission_cutoff FROM current_xp_semester)';
    $lc=fn($v)=>mb_strtolower(trim((string)$v));
    $byName=fn($a,$b)=>[$lc($a['last_name']),$lc($a['first_name']),(int)($a['student_id']??$a['instructor_id'])]
                    <=>[$lc($b['last_name']),$lc($b['first_name']),(int)($b['student_id']??$b['instructor_id'])];

    /* ---- students ---- */
    $students=pu_query($db,"SELECT s.student_id,s.student_number,s.first_name,s.last_name,
            CONCAT_WS(' ',s.first_name,s.last_name) full_name,
            COALESCE(NULLIF(TRIM(s.college),''),'Unspecified college') college,
            TRIM(COALESCE(s.program,'')) program,s.year_level,TRIM(COALESCE(s.block,'')) block,
            x.semester_xp,GREATEST(COALESCE(p.lifetime_xp,0),x.earned_xp+x.bonus_xp) level_xp
        FROM student s JOIN current_student_xp x ON x.student_id=s.student_id
        LEFT JOIN student_reward_progress p ON p.student_id=s.student_id")->get_result()->fetch_all(MYSQLI_ASSOC);
    usort($students,fn($a,$b)=>((int)$b['semester_xp']<=>(int)$a['semester_xp'])?:$byName($a,$b));
    $secTotal=[];$colTotal=[];
    foreach ($students as &$s) {
        $s['section']=trim($s['program'].' '.$s['year_level'].$s['block']);
        $s['sk']=$lc($s['section']); $s['ck']=$lc($s['college']);
        $secTotal[$s['sk']]=($secTotal[$s['sk']]??0)+1; $colTotal[$s['ck']]=($colTotal[$s['ck']]??0)+1;
    } unset($s);
    $overall=[];
    foreach (pu_query($db,"SELECT student_id,AVG(score) avg_score,COUNT(*) attempts FROM quiz_idsubmissions
            WHERE submission_id>$cut AND status IN ('submitted','graded') AND score IS NOT NULL GROUP BY student_id")->get_result() as $r) $overall[(int)$r['student_id']]=$r;
    $secRank=[];$colRank=[];$byId=[];
    foreach ($students as $s) {
        $secRank[$s['sk']]=($secRank[$s['sk']]??0)+1; $colRank[$s['ck']]=($colRank[$s['ck']]??0)+1;
        [$num,$name]=sem_level((int)$s['level_xp']);
        $ov=$overall[(int)$s['student_id']]??null; $byId[(int)$s['student_id']]=$s;
        pu_query($db,'INSERT INTO student_semester_history(semester_id,student_id,student_number,full_name,college,program,section,semester_xp,level_xp,level_num,level_name,avg_score,attempts,rank_section,section_total,rank_college,college_total) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$semesterId,(int)$s['student_id'],$s['student_number'],$s['full_name'],$s['college'],$s['program'],$s['section'],(int)$s['semester_xp'],(int)$s['level_xp'],$num,$name,
             $ov?round((float)$ov['avg_score'],2):null,$ov?(int)$ov['attempts']:0,$secRank[$s['sk']],$secTotal[$s['sk']],$colRank[$s['ck']],$colTotal[$s['ck']]]);
    }

    /* ---- subject ranks: average score, within the student's college ---- */
    $groups=[];
    foreach (pu_query($db,"SELECT qs.student_id,TRIM(q.subject) subject,AVG(qs.score) avg_score,COUNT(*) attempts
            FROM quiz_idsubmissions qs JOIN quizzes q ON q.quiz_id=qs.quiz_id
            WHERE qs.submission_id>$cut AND qs.status IN ('submitted','graded') AND qs.score IS NOT NULL AND TRIM(COALESCE(q.subject,''))<>''
            GROUP BY qs.student_id,TRIM(q.subject)")->get_result() as $r) {
        $st=$byId[(int)$r['student_id']]??null;
        if (!$st) continue;
        $groups[$st['ck'].'|'.$lc($r['subject'])][]=$r+['last_name'=>$st['last_name'],'first_name'=>$st['first_name']];
    }
    foreach ($groups as $rows) {
        usort($rows,fn($a,$b)=>(round((float)$b['avg_score'],2)<=>round((float)$a['avg_score'],2))?:$byName($a,$b));
        foreach ($rows as $i=>$r) pu_query($db,'INSERT INTO student_semester_subject_rank(semester_id,student_id,subject,avg_score,attempts,rank_in_subject,subject_total) VALUES (?,?,?,?,?,?,?)',
            [$semesterId,(int)$r['student_id'],$r['subject'],round((float)$r['avg_score'],2),(int)$r['attempts'],$i+1,count($rows)]);
    }

    /* ---- power-ups held at the end of the semester ---- */
    pu_query($db,'INSERT INTO student_semester_powerups(semester_id,student_id,level,type,remaining,permanent,bonus) SELECT ?,student_id,level,type,remaining,permanent,bonus FROM student_powerup_grants',[$semesterId]);

    /* ---- instructors: level, letter rank, alignment, leaderboard position ---- */
    $ins=pu_query($db,"SELECT instructor_id,first_name,last_name,CONCAT_WS(' ',first_name,last_name) full_name,
            COALESCE(NULLIF(TRIM(college),''),'Unspecified college') college,TRIM(COALESCE(program,'')) program,
            COALESCE(teaching_exp,0) teaching_exp,grade,course_alignment FROM instructor")->get_result()->fetch_all(MYSQLI_ASSOC);
    usort($ins,fn($a,$b)=>((int)$b['teaching_exp']<=>(int)$a['teaching_exp'])?:$byName($a,$b));
    $insColTotal=[];
    foreach ($ins as $r) $insColTotal[$lc($r['college'])]=($insColTotal[$lc($r['college'])]??0)+1;
    $insColRank=[];
    foreach ($ins as $i=>$r) {
        $ck=$lc($r['college']); $insColRank[$ck]=($insColRank[$ck]??0)+1;
        [$num,$name]=sem_instructor_level((int)$r['teaching_exp']);
        pu_query($db,'INSERT INTO instructor_semester_history(semester_id,instructor_id,full_name,college,program,teaching_exp,level_num,level_name,grade,course_alignment,rank_overall,overall_total,rank_college,college_total) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$semesterId,(int)$r['instructor_id'],$r['full_name'],$r['college'],$r['program'],(int)$r['teaching_exp'],$num,$name,$r['grade'],$r['course_alignment'],$i+1,count($ins),$insColRank[$ck],$insColTotal[$ck]]);
    }
}

/** Instructor EXP, letter rank and alignment start fresh each semester. */
function sem_reset_instructors(mysqli $db): void {
    pu_query($db,'UPDATE instructor SET teaching_exp=0,grade=NULL,course_alignment=NULL,evaluation_updated_at=NULL');
}