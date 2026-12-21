<?php
// assets/php/XP-Progress.php
//   ?action=options&mode=&field=&<filters>   -> options for one dropdown
//   ?action=search&q=                        -> quick search
//   ?action=data&mode=&metric=&<filters>     -> chart data
// Filters: college, program, section ("program|year|block"), subject, student, instructor
header('Content-Type: application/json; charset=utf-8');

// ── Edit to match your project ───────────────────────────────────────────
// session_start(); if (($_SESSION['role'] ?? '') !== 'admin') { http_response_code(403); exit('{"error":"forbidden"}'); }
$pdo = new PDO('mysql:host=localhost;dbname=dbgable;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
const SUB = 'quiz_idsubmissions';   // submissions table (name as shown in phpMyAdmin)
const SEM1_START_MONTH = 8;         // 1st sem: Aug–Dec, 2nd sem: Jan–Jul
// ─────────────────────────────────────────────────────────────────────────

function abbr(string $p): string {          // "College of Information Technology & Computer Studies" -> CITCS
    if (!preg_match('/\s/', $p)) return $p;
    $o = '';
    foreach (preg_split('/\s+/', $p) as $w)
        if (!in_array(strtolower($w), ['of', 'in', 'and', '&', 'the'], true)) $o .= mb_strtoupper(mb_substr($w, 0, 1));
    return $o ?: $p;
}
const COLLEGE_LABELS = [   // full name in the database => label shown in the dropdown (add more as needed)
    'College of Information Technology' => 'CITCS',
    'College of Information Technology & Computer Studies' => 'CITCS',
    'College of Business' => 'BSBA',
    'College of Communication' => 'BACOMM',
];
function collegeLabel(string $c): string { return COLLEGE_LABELS[$c] ?? abbr($c); }

const COLLEGE_ALIASES = [   // one college => every spelling stored in the database for it
    'College of Information Technology and Computer Studies' => [
        'College of Information Technology and Computer Studies',
        'College of Information Technology & Computer Studies',
        'College of Information Technology',
    ],
];
function collegeCanon(string $c): string {   // any spelling => the one name shown and filtered by
    foreach (COLLEGE_ALIASES as $canon => $spellings) if (in_array($c, $spellings, true)) return $canon;
    return $c;
}
function collegeSql(string $col, string $c): array {   // "col IN (?,?,...)" covering every spelling
    $names = COLLEGE_ALIASES[collegeCanon($c)] ?? [$c];
    return ["$col IN (" . implode(',', array_fill(0, count($names), '?')) . ')', $names];
}
function programLabel(string $p): string {  // "Bachelor of Science in Information Technology" -> Information Technology
    $p = preg_replace('/^Bachelor of\s+(?:Science|Arts|Applied Science)\s+in\s+/i', '', $p);
    return preg_replace('/^Bachelor of\s+/i', '', $p);
}
function sectionLabel(string $prog, $y, string $b): string { return abbr(programLabel($prog)) . ' ' . $y . $b; }
function semester(): array {                // [start, end(exclusive), label]
    $m = (int)date('n'); $y = (int)date('Y'); $sm = sprintf('%02d', SEM1_START_MONTH);
    if ($m >= SEM1_START_MONTH) return ["$y-$sm-01", ($y + 1) . '-01-01', "1st sem · $y-" . substr((string)($y + 1), 2)];
    return ["$y-01-01", "$y-$sm-01", '2nd sem · ' . ($y - 1) . '-' . substr((string)$y, 2)];
}
function months(string $s, string $e): array {
    $o = []; $d = new DateTime($s); $end = new DateTime($e);
    while ($d < $end) { $o[$d->format('Y-m')] = $d->format('M'); $d->modify('+1 month'); }
    return $o;
}
function rows(PDO $pdo, string $sql, array $p = []): array { $st = $pdo->prepare($sql); $st->execute($p); return $st->fetchAll(); }
function monthly(PDO $pdo, string $sql, array $p, array $mo): array {   // sql returns m ('YYYY-MM'), v
    $got = []; foreach (rows($pdo, $sql, $p) as $r) $got[$r['m']] = (float)$r['v'];
    $o = []; foreach ($mo as $k => $l) $o[] = ['label' => $l, 'v' => $got[$k] ?? 0];
    return $o;
}
function groups(PDO $pdo, string $sql, array $p, ?callable $fn = null): array {   // sql returns l, v
    return array_map(fn($r) => ['label' => $fn ? $fn((string)$r['l']) : (string)$r['l'], 'v' => round((float)$r['v'], 1)], rows($pdo, $sql, $p));
}
function scores(PDO $pdo, string $sql, array $p): array {
    $st = $pdo->prepare($sql); $st->execute($p); return array_map('floatval', $st->fetchAll(PDO::FETCH_COLUMN));
}

// ── filter builders: each returns [" AND ...", params] ───────────────────
function stFilter(array $F, string $mode, string $a = 'st'): array {      // which students
    $w = []; $p = [];
    if ($mode !== 'instructor') {   // in instructor mode, college/program only narrow the instructor list
        if ($F['college'] !== '') { [$cs, $cq] = collegeSql("$a.college", $F['college']); $w[] = $cs; array_push($p, ...$cq); }
        if ($F['program'] !== '') { $w[] = "$a.program=?"; $p[] = $F['program']; }
    }
    if ($mode === 'student' && $F['student'] !== '') { $w[] = "$a.student_id=?"; $p[] = $F['student']; }
    if ($mode !== 'overall' && $F['section'] !== '') {
        [$pr, $y, $b] = array_pad(explode('|', $F['section']), 3, '');
        $w[] = "($a.program=? AND $a.year_level=? AND $a.block=?)"; array_push($p, $pr, (int)$y, $b);
    }
    return [$w ? ' AND ' . implode(' AND ', $w) : '', $p];
}
function instrFilter(array $F, string $mode, string $col): array {        // which instructors
    if ($mode !== 'instructor') return ['', []];
    if ($F['instructor'] !== '') return [" AND $col=?", [$F['instructor']]];
    $w = []; $p = [];
    if ($F['college'] !== '') { [$cs, $cq] = collegeSql('college', $F['college']); $w[] = $cs; array_push($p, ...$cq); }
    if ($F['program'] !== '') { $w[] = 'program=?'; $p[] = $F['program']; }
    return $w ? [" AND $col IN (SELECT instructor_id FROM instructor WHERE " . implode(' AND ', $w) . ')', $p] : ['', []];
}
function subjFilter(array $F): array { return $F['subject'] !== '' ? [' AND q.subject=?', [$F['subject']]] : ['', []]; }
function ctx(array $F, string $mode): array {                              // submissions context
    [$a, $ap] = stFilter($F, $mode); [$b, $bp] = instrFilter($F, $mode, 'q.instructor_id'); [$c, $cp] = subjFilter($F);
    return [$a . $b . $c, array_merge($ap, $bp, $cp)];
}

try {
    $g = fn(string $k) => trim((string)($_GET[$k] ?? ''));
    $F = ['college' => collegeCanon($g('college')), 'program' => $g('program'), 'section' => $g('section'),
          'subject' => $g('subject'), 'student' => $g('student'), 'instructor' => $g('instructor')];
    $mode = in_array($g('mode'), ['student', 'instructor', 'overall'], true) ? $g('mode') : 'student';
    $action = $_GET['action'] ?? 'data';
    $SUB = SUB;
    $FROM = "$SUB sb JOIN student st ON st.student_id=sb.student_id JOIN quizzes q ON q.quiz_id=sb.quiz_id";

    // ── options for one dropdown ─────────────────────────────────────────
    if ($action === 'options') {
        $field = $g('field'); $G = $F;
        if ($field === 'college') {
           $out = [];
            foreach (rows($pdo, "SELECT DISTINCT college c FROM student WHERE college<>'' UNION SELECT DISTINCT college FROM instructor WHERE college<>'' ORDER BY c") as $r) {
                $cn = collegeCanon($r['c']);   // the same college spelled differently shows once
                $out[$cn] = ['value' => $cn, 'label' => collegeLabel($cn)];
            }
            $out = array_values($out);
        } elseif ($field === 'program') {
           [$cs, $cq] = $F['college'] !== '' ? collegeSql('college', $F['college']) : ['', []]; $c = $cs !== '' ? " AND $cs" : ''; $cp = $cq;
            $out = array_map(fn($r) => ['value' => $r['p'], 'label' => programLabel($r['p'])],
                rows($pdo, "SELECT DISTINCT program p FROM student WHERE program<>''$c UNION SELECT DISTINCT program FROM instructor WHERE program<>''$c ORDER BY p", array_merge($cp, $cp)));
        } elseif ($field === 'instructor') {
             $c = ''; $cp = [];
            if ($F['college'] !== '') { [$cs, $cq] = collegeSql('college', $F['college']); $c .= " AND $cs"; $cp = $cq; }
            if ($F['program'] !== '') { $c .= ' AND program=?'; $cp[] = $F['program']; }
            $out = rows($pdo, "SELECT instructor_id AS value, CONCAT(first_name,' ',last_name) AS label FROM instructor WHERE status='Active'$c ORDER BY last_name, first_name", $cp);
        } elseif ($field === 'subject') {
            if ($mode === 'instructor') {
                $out = $F['instructor'] === '' ? [] : array_map(fn($r) => ['value' => $r['s'], 'label' => $r['s']],
                    rows($pdo, "SELECT DISTINCT subject s FROM quizzes WHERE status<>'removed' AND instructor_id=? ORDER BY s", [$F['instructor']]));
            } else {
                $G['subject'] = ''; $G['student'] = ''; [$a, $ap] = stFilter($G, 'student');
                $out = array_map(fn($r) => ['value' => $r['s'], 'label' => $r['s']],
                    rows($pdo, "SELECT DISTINCT q.subject s FROM $FROM WHERE q.status<>'removed'$a ORDER BY s", $ap));
            }
        } elseif ($field === 'section') {
            $G['section'] = ''; $G['student'] = ''; [$a, $ap] = stFilter($G, $mode === 'instructor' ? 'instructor' : 'student'); $ex = ''; $ep = [];
            if ($mode === 'instructor') {
                if ($F['instructor'] === '') { $out = []; goto done; }
                $ex = " AND EXISTS (SELECT 1 FROM $SUB sb JOIN quizzes q ON q.quiz_id=sb.quiz_id WHERE sb.student_id=st.student_id AND q.instructor_id=?"
                    . ($F['subject'] !== '' ? ' AND q.subject=?' : '') . ')';
                $ep = array_values(array_filter([$F['instructor'], $F['subject']], fn($x) => $x !== ''));
            }
            $out = array_map(fn($r) => ['value' => $r['p'] . '|' . $r['y'] . '|' . $r['b'], 'label' => sectionLabel($r['p'], $r['y'], $r['b'])],
                rows($pdo, "SELECT DISTINCT st.program p, st.year_level y, st.block b FROM student st WHERE st.status='Active' AND st.program<>''$a$ex ORDER BY st.program, st.year_level, st.block", array_merge($ap, $ep)));
        } else {   // student
            $G['student'] = ''; [$a, $ap] = stFilter($G, 'student'); $ex = ''; $ep = [];
            if ($F['subject'] !== '') { $ex = " AND EXISTS (SELECT 1 FROM $SUB sb JOIN quizzes q ON q.quiz_id=sb.quiz_id WHERE sb.student_id=st.student_id AND q.subject=?)"; $ep = [$F['subject']]; }
            $out = rows($pdo, "SELECT st.student_id AS value, CONCAT(st.first_name,' ',st.last_name) AS label FROM student st WHERE st.status='Active'$a$ex ORDER BY st.last_name, st.first_name", array_merge($ap, $ep));
        }
        done:
        echo json_encode(['options' => $out]); exit;
    }

    // ── search ───────────────────────────────────────────────────────────
    if ($action === 'search') {
        $q = $g('q'); $like = '%' . $q . '%'; $res = [];
        if ($q !== '') {
            foreach (rows($pdo, "SELECT student_id v, CONCAT(first_name,' ',last_name) l, student_number n FROM student WHERE CONCAT(first_name,' ',last_name) LIKE ? OR student_number LIKE ? LIMIT 6", [$like, $like]) as $r)
                $res[] = ['view' => 'student', 'value' => $r['v'], 'label' => $r['l'], 'sub' => 'Student · ' . $r['n']];
            foreach (rows($pdo, "SELECT instructor_id v, CONCAT(first_name,' ',last_name) l FROM instructor WHERE CONCAT(first_name,' ',last_name) LIKE ? LIMIT 4", [$like]) as $r)
                $res[] = ['view' => 'instructor', 'value' => $r['v'], 'label' => $r['l'], 'sub' => 'Instructor'];
            foreach (rows($pdo, "SELECT DISTINCT college c FROM student WHERE college<>''") as $r)
                if (stripos($r['c'], $q) !== false || stripos(collegeLabel($r['c']), $q) !== false) $res[] = ['view' => 'college', 'value' => $r['c'], 'label' => collegeLabel($r['c']), 'sub' => 'College · ' . $r['c']];
            foreach (rows($pdo, "SELECT DISTINCT program p FROM student WHERE program<>''") as $r)
                if (stripos($r['p'], $q) !== false) $res[] = ['view' => 'program', 'value' => $r['p'], 'label' => programLabel($r['p']), 'sub' => 'Program'];
        }
        echo json_encode(['results' => array_slice($res, 0, 12)]); exit;
    }

    // ── chart data ───────────────────────────────────────────────────────
    $metric = $g('metric');
    [$s, $e, $semLabel] = semester(); $mo = months($s, $e);
    $out = ['semester' => $semLabel, 'unit' => 'XP', 'kind' => 'line', 'title' => '', 'points' => []];
    [$w, $wp] = ctx($F, $mode);

    switch ($metric) {
        case 'xp_earned': case 'xp_given':   // quiz XP + XP awarded by instructors
            $out['title'] = $metric === 'xp_given' ? 'XP given to students' : 'XP earned';
            $sql = "SELECT m, SUM(v) v FROM (SELECT DATE_FORMAT(sb.submitted_at,'%Y-%m') m, COALESCE(sb.xp_earned,0) v FROM $FROM WHERE sb.submitted_at>=? AND sb.submitted_at<?$w";
            $p = array_merge([$s, $e], $wp);
            if ($F['subject'] === '') {   // awards are not tied to a subject
                [$a, $ap] = stFilter($F, $mode); [$i, $ip] = instrFilter($F, $mode, 'a.instructor_id');
                $sql .= " UNION ALL SELECT DATE_FORMAT(a.awarded_at,'%Y-%m'), a.amount FROM instructor_student_xp_awards a JOIN student st ON st.student_id=a.student_id WHERE a.awarded_at>=? AND a.awarded_at<?$a$i";
                $p = array_merge($p, [$s, $e], $ap, $ip);
            }
            $out['points'] = monthly($pdo, $sql . ') t GROUP BY m', $p, $mo); break;
        case 'xp_spent':
            $out['title'] = 'XP spent';
            $out['points'] = monthly($pdo, "SELECT DATE_FORMAT(r.redeemed_at,'%Y-%m') m, SUM(r.xp_cost) v FROM grade_boost_redemptions r JOIN student st ON st.student_id=r.student_id
                LEFT JOIN quizzes q ON q.quiz_id=r.quiz_id WHERE r.redeemed_at>=? AND r.redeemed_at<?$w GROUP BY m", array_merge([$s, $e], $wp), $mo); break;
        case 'completed':
            $out['kind'] = 'bar'; $out['unit'] = 'quizzes'; $out['title'] = 'Completed quizzes';
            $out['points'] = monthly($pdo, "SELECT DATE_FORMAT(sb.submitted_at,'%Y-%m') m, COUNT(*) v FROM $FROM WHERE sb.submitted_at>=? AND sb.submitted_at<?$w GROUP BY m", array_merge([$s, $e], $wp), $mo); break;
        case 'score':
            $out['kind'] = 'score'; $out['unit'] = '%'; $out['title'] = $mode === 'instructor' ? 'Average quiz score of their students' : 'Average score';
            $out['scores'] = scores($pdo, "SELECT sb.score FROM $FROM WHERE sb.score IS NOT NULL AND sb.submitted_at>=? AND sb.submitted_at<?$w", array_merge([$s, $e], $wp)); break;
        case 'quizzes':   // instructor: quizzes created
            $out['kind'] = 'bar'; $out['unit'] = 'quizzes'; $out['title'] = 'Quizzes created';
            [$a, $ap] = stFilter($F, $mode); [$b, $bp] = instrFilter($F, $mode, 'q.instructor_id'); [$c, $cp] = subjFilter($F);
            $ex = $a !== '' ? " AND EXISTS (SELECT 1 FROM $SUB sb JOIN student st ON st.student_id=sb.student_id WHERE sb.quiz_id=q.quiz_id$a)" : '';
            $out['points'] = monthly($pdo, "SELECT DATE_FORMAT(q.created_at,'%Y-%m') m, COUNT(*) v FROM quizzes q WHERE q.status<>'removed' AND q.created_at>=? AND q.created_at<?$b$c$ex GROUP BY m",
                array_merge([$s, $e], $bp, $cp, $ap), $mo); break;
        case 'teach_xp':  // instructor: teaching XP (running total, no dated history)
            $c = ''; $cp = [];
            if ($F['instructor'] !== '') { $c = ' AND instructor_id=?'; $cp = [$F['instructor']]; }
            else { if ($F['college'] !== '') { [$cs, $cq] = collegeSql('college', $F['college']); $c .= " AND $cs"; array_push($cp, ...$cq); }if ($F['program'] !== '') { $c .= ' AND program=?'; $cp[] = $F['program']; } }
            $rowsT = groups($pdo, "SELECT CONCAT(first_name,' ',last_name) l, COALESCE(teaching_exp,0) v FROM instructor WHERE status='Active'$c ORDER BY teaching_exp DESC", $cp);
            $out['title'] = 'Teaching XP earned'; $out['points'] = $rowsT;
            if ($F['instructor'] !== '') { $out['note'] = 'Teaching XP is stored as one running total, so there is no history to plot over the semester yet.'; }
            else $out['kind'] = 'bar';
            break;
        case 'year_avg':
            $out['kind'] = 'pie'; $out['unit'] = '%'; $out['title'] = 'Average score by year level';
            $out['points'] = groups($pdo, "SELECT CONCAT('Year ', st.year_level) l, AVG(sb.score) v FROM $FROM WHERE sb.score IS NOT NULL AND sb.submitted_at>=? AND sb.submitted_at<?$w GROUP BY st.year_level ORDER BY st.year_level", array_merge([$s, $e], $wp)); break;
        case 'subject_avg':
            $out['kind'] = 'bar'; $out['unit'] = '%'; $out['title'] = 'Average score by subject';
            $out['points'] = groups($pdo, "SELECT q.subject l, AVG(sb.score) v FROM $FROM WHERE sb.score IS NOT NULL AND sb.submitted_at>=? AND sb.submitted_at<?$w GROUP BY q.subject ORDER BY q.subject", array_merge([$s, $e], $wp)); break;
        case 'section_avg':
            $out['kind'] = 'bar'; $out['unit'] = '%'; $out['title'] = 'Average score per section';
            $out['points'] = groups($pdo, "SELECT CONCAT(st.program,'|',st.year_level,'|',st.block) l, AVG(sb.score) v FROM $FROM WHERE sb.score IS NOT NULL AND sb.submitted_at>=? AND sb.submitted_at<?$w
                GROUP BY st.program, st.year_level, st.block ORDER BY st.program, st.year_level, st.block", array_merge([$s, $e], $wp),
                function ($l) { [$p, $y, $b] = explode('|', $l); return sectionLabel($p, $y, $b); }); break;
        case 'program_xp':
            [$a, $ap] = stFilter($F, 'overall');
            $out['kind'] = 'bar'; $out['title'] = 'XP per program';
            $out['points'] = groups($pdo, "SELECT st.program l, SUM(v.xp) v FROM student st JOIN v_student_xp v ON v.student_id=st.student_id WHERE st.status='Active'$a GROUP BY st.program ORDER BY st.program", $ap, 'programLabel'); break;
        case 'instructor_xp':
            $c = ''; $cp = [];
            if ($F['college'] !== '') { $c .= ' AND college=?'; $cp[] = $F['college']; } if ($F['program'] !== '') { $c .= ' AND program=?'; $cp[] = $F['program']; }
            $out['kind'] = 'bar'; $out['title'] = 'Teaching XP per instructor';
            $out['points'] = groups($pdo, "SELECT CONCAT(first_name,' ',last_name) l, COALESCE(teaching_exp,0) v FROM instructor WHERE status='Active'$c ORDER BY teaching_exp DESC", $cp); break;
        default: http_response_code(400); echo json_encode(['error' => 'Unknown metric']); exit;
    }
    echo json_encode($out);
} catch (Throwable $ex) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not load analytics.']);
}