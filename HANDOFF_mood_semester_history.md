# Hand-off: mood check-ins, semester close, semester history

Written for whoever continues the project. Read this before changing anything in these areas.

## What was added

### 1. Mood check-ins
- **Students:** a popup once per day at login (`mood.php`) and a short form after a quiz scored 75 or below (only when the result is fully graded). Students can skip. Completing at least 3 daily check-ins in a week gives 25 XP once; the XP depends on taking part, never on the mood chosen. The UI is in `student.js` (isolated in a shadow root, faces drawn as SVG).
- **Admin only:** a card at the bottom of the Reports tab (`admin.js`, data from `admin_mood.php`). It shows averages by semester, college and section, mood against quiz scores, and a follow-up list of students with 3 bad or very bad check-ins in a row. Each follow-up has a status and a note (`student_wellbeing_followups`). Groups with fewer than 3 responders are hidden. **Instructors cannot see mood data.**
- Tunable constants: top of `mood.php` (`MOOD_PASS_SCORE`, `MOOD_WEEKLY_MIN_DAYS`, `MOOD_WEEKLY_XP`) and `admin_mood.php` (`MOOD_MIN_GROUP`, `MOOD_FLAG_STREAK`).

### 2. Semester close workflow
1. Admin: Reports tab, mood card, **Start new semester**. This sends a request (`semester_close.php`).
2. Every active instructor who has teaching assignments gets a banner and popup on the instructor page. They confirm that grades are final. Confirming is blocked while any of their submissions is `pending_review`.
3. When everyone has confirmed, the admin continues in **Settings, Close a semester and restart student XP** (the existing export-and-reset card: `student-semester.js` and `admin_student_semester.php`).
4. `semester_reset()` in `student_semester_service.php` calls `sem_close_gate()` (refuses unless all confirmed), then `sem_archive_history()`, then `sem_reset_instructors()`, then the original reset. It all runs in one transaction.

**Grade lock** (`semester_close_lock.php`): while an instructor has confirmed and has nothing waiting for grading, these return HTTP 423: grading changes (`grade_submission.php`), editing or deleting quizzes (`get_quiz.php`), students starting their quizzes (`powerups.php`, start action) and grade boosts (`redeem_grade_boost.php`). The instructor can withdraw the confirmation from the banner. New ungraded work withdraws it automatically. `approve_submission.php` is deliberately **not** locked.

### 3. Semester history
At reset the system stores each student's level, XP and rank by section and college (`student_semester_history`), rank by subject using average score within the college (`student_semester_subject_rank`), power-ups held (`student_semester_powerups`), and each instructor's level, letter rank, alignment and rank (`instructor_semester_history`). Then instructor teaching EXP, grade and alignment are cleared. Ranks are unique positions ordered by XP, last name, first name, id, the same as the leaderboards.
- Students see a **Semester history** card in the XP tab (`student_semester_history.php`).
- Instructors see **Teaching history** in the Leaderboard tab (`get_instructor_semester_history.php`).

## Files

New in `assets/php/`: `mood.php`, `admin_mood.php`, `semester_close.php`, `semester_close_lock.php`, `semester_history_service.php`, `student_semester_history.php`, `get_instructor_semester_history.php`.

Changed (verify each edit is present): `auth_guard.php` (`semester_close.php` added to the admin and instructor list in `auth_enforce`), `powerup_service.php` (`pu_balance` reads the view, `pu_quiz` uses `student_in_quiz_section`), `platform_guard.php` (section helpers), `get_student_quizzes.php`, `get_admin_leaderboards.php`, `get_student_leaderboard.php`, `grade_submission.php`, `redeem_grade_boost.php`, `get_quiz.php`, `powerups.php`, `student_semester_service.php`, `award_student_xp.php`, and the UI in `student.js`, `instructor.js`, `admin.js`, `assets/js/admin/student-semester.js`.

New migrations in `assets/sql/`: `20261209_mood_checkins.sql`, `20261209_semester_history.sql`, `20261209_semester_views_with_mood.sql`, `20261209_semester_workflow.sql`. `20261119_stacked_grade_boosts.sql` was rewritten so it can run twice.

## Secrets and configuration
`config.php` loads the database credentials and API keys from a private file **outside the repository**: `gable-private/config.php` (or the path in the `GABLE_PRIVATE_CONFIG` environment variable). Create that private file on your machine before running anything. **Never commit credentials or API keys, and never replace `config.php` with a local copy that has them inline.**

## Database setup
1. Import `full_system.sql` into an empty database, then run `php tools\migrate.php`.
2. `current_xp_semester`, `current_student_xp` and `mood_semesters` are **views**. `current_student_xp` includes quiz XP, power-up bonuses, instructor awards and mood XP, less boosts and power-up use.
3. If an older development database has `current_student_xp` or `current_xp_semester` as plain tables, rename them before migrating (for example `RENAME TABLE current_student_xp TO old_current_student_xp;`). Otherwise migration `20261117` cannot create the views.
4. `tools\seed_demo.php` creates demo accounts for testing (development only).

## Rules to remember
- `auth_enforce()` in `auth_guard.php` (loaded by `config.php`) decides which role may call a file **by file name**. Unknown names default to student-only. Admin files start with `admin_` or `get_admin_`; instructor files start with `get_instructor` or are listed. A file used by two roles must be added to the shared list.
- The project expects short program codes (`BSIT`) and sections like `BSIT 4Z`. The helpers in `platform_guard.php` also accept full program names.
- Never reset a semester without exporting the database first.
- `semester_close.php` action `start_semester` is disabled on purpose. Use the Settings card.

## Test checklist
1. Seed demo data. Log in as a student: mood popup, answer a quiz, mood form if the score is 75 or below.
2. Admin Reports: mood card shows data once 3 students in a section have responded.
3. Admin: Start new semester sends a request. Instructor: banner and popup, confirm (blocked while submissions are pending). Withdraw, then confirm again.
4. While confirmed: grading, editing a quiz and a student starting a quiz are refused.
5. Admin Settings: export, then reset. Check the history tables, the student XP tab card and the instructor Leaderboard card.

## Known gaps
- The admin archive view with CSV export was not built.
- Instructor course alignment may refill from `instructor_quiz_alignment_evaluations` after a reset; scope it to the new semester if that happens.
- The live subject leaderboard ranks by XP in that subject; the history ranks by average score.
- Semester-close notices use a banner and popup. `instructor_notifications` now allows empty student and quiz IDs, so a bell entry is possible.
- Remove the `'debug'` fields from `studentXP.php` and `get_student_leaderboard.php` before release.
