-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 21, 2026 at 01:38 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `dbgable`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `admin_id` int(11) NOT NULL,
  `admin_number` int(11) DEFAULT NULL,
  `institutional_email` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `first_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `last_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `middle_initial` char(1) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `college` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`admin_id`, `admin_number`, `institutional_email`, `first_name`, `last_name`, `middle_initial`, `college`, `password`) VALUES
(11, 90000001, 'demo.admin@gable.local', 'Demo', 'Administrator', NULL, 'College of Information Technology', '$2y$10$DqDPCTxgxp4PTHElx4jZ2.lHA0DFOzjVZgdXi9N3Rd9qL/K5yfjhe');

-- --------------------------------------------------------

--
-- Table structure for table `ai_pending_requests`
--

CREATE TABLE `ai_pending_requests` (
  `owner_key` varchar(100) NOT NULL,
  `request_key` varchar(100) NOT NULL,
  `expires_at` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_review_sets`
--

CREATE TABLE `ai_review_sets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `scope` varchar(190) NOT NULL,
  `owner_id` int(11) NOT NULL,
  `role` varchar(16) NOT NULL,
  `feature` varchar(32) NOT NULL,
  `quiz_id` int(11) NOT NULL DEFAULT 0,
  `fingerprint` char(64) NOT NULL,
  `context_json` longtext NOT NULL,
  `state_json` longtext NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `source_hash` char(64) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_review_versions`
--

CREATE TABLE `ai_review_versions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `set_id` bigint(20) UNSIGNED NOT NULL,
  `version` int(11) NOT NULL,
  `response_json` longtext NOT NULL,
  `hidden` tinyint(4) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_usage_limits`
--

CREATE TABLE `ai_usage_limits` (
  `owner_key` varchar(100) NOT NULL,
  `usage_day` date NOT NULL,
  `requests` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `announcement_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `target` enum('all','students','instructors') NOT NULL,
  `priority` enum('normal','important','urgent') NOT NULL DEFAULT 'normal',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Stand-in structure for view `current_student_xp`
-- (See below for the actual view)
--
CREATE TABLE `current_student_xp` (
`student_id` int(11)
,`earned_xp` decimal(32,0)
,`bonus_xp` decimal(34,0)
,`spent_xp` decimal(33,0)
,`semester_xp` decimal(35,0)
,`xp` decimal(37,0)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `current_xp_semester`
-- (See below for the actual view)
--
CREATE TABLE `current_xp_semester` (
`semester_id` int(11)
,`label` varchar(100)
,`started_at` datetime
,`scheduled_end` date
,`closed_at` datetime
,`submission_cutoff` int(11)
,`redemption_cutoff` int(11)
,`use_cutoff` int(11)
,`opened_by` int(11)
,`closed_by` int(11)
);

-- --------------------------------------------------------

--
-- Table structure for table `flags`
--

CREATE TABLE `flags` (
  `flag_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `question_index` int(11) NOT NULL,
  `reason` varchar(500) NOT NULL,
  `status` enum('pending','resolved') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `resolved_at` timestamp NULL DEFAULT NULL,
  `resolved_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `game_questions`
--

CREATE TABLE `game_questions` (
  `question_id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `section` varchar(100) NOT NULL,
  `topic` varchar(150) NOT NULL,
  `game_mode` varchar(50) NOT NULL,
  `question_text` text DEFAULT NULL,
  `answer` varchar(255) NOT NULL,
  `option_a` varchar(255) DEFAULT NULL,
  `option_b` varchar(255) DEFAULT NULL,
  `option_c` varchar(255) DEFAULT NULL,
  `option_d` varchar(255) DEFAULT NULL,
  `hint` text DEFAULT NULL,
  `jumbled_word` varchar(255) DEFAULT NULL,
  `crossword_row` int(11) DEFAULT NULL,
  `crossword_col` int(11) DEFAULT NULL,
  `crossword_direction` enum('across','down') DEFAULT NULL,
  `crossword_number` int(11) DEFAULT NULL,
  `points` int(11) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `grade_boost_redemptions`
--

CREATE TABLE `grade_boost_redemptions` (
  `redemption_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `submission_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `xp_cost` int(11) NOT NULL DEFAULT 350,
  `score_before` decimal(5,2) NOT NULL DEFAULT 0.00,
  `score_after` decimal(5,2) NOT NULL DEFAULT 0.00,
  `redeemed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `instructor`
--

CREATE TABLE `instructor` (
  `instructor_id` int(11) NOT NULL,
  `instructor_number` int(11) DEFAULT NULL,
  `institutional_email` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `first_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `last_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `college` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `program` varchar(100) DEFAULT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `teaching_exp` int(11) DEFAULT 0,
  `grade_xp_awarded` int(11) NOT NULL DEFAULT 0,
  `grade` varchar(5) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Active',
  `course_alignment` tinyint(3) UNSIGNED DEFAULT NULL,
  `evaluation_updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `instructor`
--

INSERT INTO `instructor` (`instructor_id`, `instructor_number`, `institutional_email`, `first_name`, `last_name`, `college`, `program`, `password`, `teaching_exp`, `grade_xp_awarded`, `grade`, `status`, `course_alignment`, `evaluation_updated_at`) VALUES
(9118, 90000002, 'demo.instructor@gable.local', 'Demo', 'Instructor', 'College of Information Technology', 'BSIT', '$2y$10$DqDPCTxgxp4PTHElx4jZ2.lHA0DFOzjVZgdXi9N3Rd9qL/K5yfjhe', 0, 0, 'F', 'Active', 100, '2026-12-20 20:07:18');

-- --------------------------------------------------------

--
-- Table structure for table `instructor_notifications`
--

CREATE TABLE `instructor_notifications` (
  `notification_id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `quiz_id` int(11) DEFAULT NULL,
  `submission_id` int(11) DEFAULT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'submit',
  `title` varchar(150) NOT NULL,
  `message` varchar(255) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `instructor_quiz_alignment_evaluations`
--

CREATE TABLE `instructor_quiz_alignment_evaluations` (
  `evaluation_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `alignment_percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `content_relevance_percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `evaluated_by` int(11) NOT NULL,
  `evaluated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `review_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `instructor_quiz_rewards`
--

CREATE TABLE `instructor_quiz_rewards` (
  `reward_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `reward_type` varchar(50) NOT NULL,
  `exp_awarded` int(11) NOT NULL DEFAULT 0,
  `pass_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `valid_submissions` int(11) NOT NULL DEFAULT 0,
  `passed_submissions` int(11) NOT NULL DEFAULT 0,
  `awarded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `instructor_semester_history`
--

CREATE TABLE `instructor_semester_history` (
  `semester_id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `college` varchar(100) DEFAULT NULL,
  `program` varchar(100) DEFAULT NULL,
  `teaching_exp` int(11) NOT NULL DEFAULT 0,
  `level_num` tinyint(4) NOT NULL,
  `level_name` varchar(40) NOT NULL,
  `grade` varchar(5) DEFAULT NULL,
  `course_alignment` tinyint(3) UNSIGNED DEFAULT NULL,
  `rank_overall` int(11) DEFAULT NULL,
  `overall_total` int(11) DEFAULT NULL,
  `rank_college` int(11) DEFAULT NULL,
  `college_total` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `instructor_student_xp_awards`
--

CREATE TABLE `instructor_student_xp_awards` (
  `award_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `amount` int(11) NOT NULL,
  `reason` varchar(200) NOT NULL,
  `awarded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `instructor_syllabi`
--

CREATE TABLE `instructor_syllabi` (
  `id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `file_data` mediumblob NOT NULL,
  `content` mediumtext NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `accepted_by` int(11) DEFAULT NULL,
  `accepted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_rate_limits`
--

CREATE TABLE `login_rate_limits` (
  `bucket` char(64) NOT NULL,
  `window_start` bigint(20) NOT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_rate_limits`
--

INSERT INTO `login_rate_limits` (`bucket`, `window_start`, `attempts`) VALUES
('227a139b2d0f158050b5542327a01af02caf27028d0e765c5c3b769a71257468', 1797854249, 1);

-- --------------------------------------------------------

--
-- Table structure for table `maintenance_state`
--

CREATE TABLE `maintenance_state` (
  `id` tinyint(4) NOT NULL,
  `enabled` tinyint(4) NOT NULL DEFAULT 0,
  `generation` int(11) NOT NULL DEFAULT 0,
  `deadline` bigint(20) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Stand-in structure for view `mood_semesters`
-- (See below for the actual view)
--
CREATE TABLE `mood_semesters` (
`semester_id` int(11)
,`label` varchar(100)
,`started_at` datetime
,`ended_at` datetime
);

-- --------------------------------------------------------

--
-- Table structure for table `old_current_student_xp`
--

CREATE TABLE `old_current_student_xp` (
  `student_id` int(11) NOT NULL,
  `xp` int(11) NOT NULL DEFAULT 0,
  `earned_xp` int(11) NOT NULL DEFAULT 0,
  `bonus_xp` int(11) NOT NULL DEFAULT 0,
  `spent_xp` int(11) NOT NULL DEFAULT 0,
  `semester_xp` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `old_current_xp_semester`
--

CREATE TABLE `old_current_xp_semester` (
  `semester_id` tinyint(4) NOT NULL,
  `submission_cutoff` int(11) NOT NULL DEFAULT 0,
  `started_at` datetime NOT NULL DEFAULT '2000-01-01 00:00:00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `old_mood_semesters`
--

CREATE TABLE `old_mood_semesters` (
  `semester_id` int(11) NOT NULL,
  `label` varchar(60) NOT NULL,
  `started_at` datetime NOT NULL,
  `ended_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quizzes`
--

CREATE TABLE `quizzes` (
  `quiz_id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `section` varchar(100) NOT NULL,
  `mode` enum('formal','informal') NOT NULL DEFAULT 'formal',
  `quiz_type` varchar(100) NOT NULL,
  `due_date` date DEFAULT NULL,
  `time_limit` int(11) NOT NULL,
  `xp_reward` int(11) NOT NULL,
  `instructions` text DEFAULT NULL,
  `questions` longtext DEFAULT NULL,
  `status` enum('draft','active','removed') NOT NULL DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quiz_idsubmissions`
--

CREATE TABLE `quiz_idsubmissions` (
  `submission_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `answers` longtext NOT NULL,
  `score` decimal(5,2) DEFAULT 0.00,
  `xp_earned` int(11) DEFAULT 0,
  `status` varchar(30) DEFAULT 'submitted',
  `submitted_at` timestamp NULL DEFAULT current_timestamp(),
  `approved_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quiz_reviewer_settings`
--

CREATE TABLE `quiz_reviewer_settings` (
  `quiz_id` int(11) NOT NULL,
  `reviewer_enabled` tinyint(4) NOT NULL DEFAULT 0,
  `answers_released` tinyint(4) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quiz_submission_snapshots`
--

CREATE TABLE `quiz_submission_snapshots` (
  `submission_id` int(11) NOT NULL,
  `snapshot_json` longtext NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `schema_migrations`
--

CREATE TABLE `schema_migrations` (
  `name` varchar(255) NOT NULL,
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `schema_migrations`
--

INSERT INTO `schema_migrations` (`name`, `applied_at`) VALUES
('00000000_baseline.sql', '2026-11-26 13:10:59'),
('20261112_final_opening_alerts.sql', '2026-11-26 13:10:59'),
('20261112_powerups.sql', '2026-11-26 13:10:59'),
('20261112_quiz_sessions.sql', '2026-11-26 13:10:59'),
('20261112_studybuddy_history.sql', '2026-11-26 13:10:59'),
('20261113_review_history.sql', '2026-11-26 13:10:59'),
('20261114_admin_quiz_removal.sql', '2026-11-26 13:10:59'),
('20261114_maintenance_countdown.sql', '2026-11-26 13:10:59'),
('20261114_syllabus.sql', '2026-11-26 13:10:59'),
('20261115_alignment_workflow.sql', '2026-11-26 13:10:59'),
('20261115_project_integrity.sql', '2026-11-26 13:10:59');

-- --------------------------------------------------------

--
-- Table structure for table `semester_close_confirmations`
--

CREATE TABLE `semester_close_confirmations` (
  `request_id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `semester_close_requests`
--

CREATE TABLE `semester_close_requests` (
  `request_id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `next_label` varchar(60) DEFAULT NULL,
  `message` varchar(500) DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `status` enum('open','completed','cancelled') NOT NULL DEFAULT 'open',
  `requested_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_reminded_at` datetime DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student`
--

CREATE TABLE `student` (
  `student_id` int(11) NOT NULL,
  `student_number` int(11) DEFAULT NULL,
  `institutional_email` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `first_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `last_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `college` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `program` varchar(100) DEFAULT NULL,
  `year_level` int(11) DEFAULT NULL,
  `block` char(1) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student`
--

INSERT INTO `student` (`student_id`, `student_number`, `institutional_email`, `first_name`, `last_name`, `college`, `program`, `year_level`, `block`, `password`, `status`) VALUES
(9026, 90000003, 'demo.student@gable.local', 'Demo', 'Student', 'College of Information Technology and Computer Studies', 'BSIT', 3, 'A', '$2y$10$Av.aTlg0Lft6ZowjjY5scO8zaIdcRcOaSAbqxTjFuc0tSf7gDVdhK', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `student_announcement_notification_reads`
--

CREATE TABLE `student_announcement_notification_reads` (
  `student_id` int(11) NOT NULL,
  `announcement_id` int(11) NOT NULL,
  `read_at` timestamp NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_mood_checkins`
--

CREATE TABLE `student_mood_checkins` (
  `checkin_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `context` enum('login','quiz') NOT NULL,
  `mood` tinyint(1) NOT NULL,
  `quiz_id` int(11) DEFAULT NULL,
  `submission_id` int(11) DEFAULT NULL,
  `score_at_time` decimal(5,2) DEFAULT NULL,
  `login_date` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `student_mood_weekly_rewards`
--

CREATE TABLE `student_mood_weekly_rewards` (
  `student_id` int(11) NOT NULL,
  `week_start` date NOT NULL,
  `xp_awarded` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_notification_dismissals`
--

CREATE TABLE `student_notification_dismissals` (
  `student_id` int(11) NOT NULL,
  `notification_type` varchar(20) NOT NULL,
  `notification_id` int(11) NOT NULL,
  `dismissed_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_powerup_grants`
--

CREATE TABLE `student_powerup_grants` (
  `student_id` int(11) NOT NULL,
  `level` int(11) NOT NULL,
  `type` varchar(32) NOT NULL,
  `remaining` int(11) NOT NULL DEFAULT 0,
  `permanent` tinyint(4) NOT NULL DEFAULT 0,
  `bonus` int(11) NOT NULL DEFAULT 0,
  `granted_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_powerup_uses`
--

CREATE TABLE `student_powerup_uses` (
  `use_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `question_index` int(11) NOT NULL,
  `type` varchar(32) NOT NULL,
  `xp_cost` int(11) NOT NULL DEFAULT 0,
  `payload` longtext NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_quiz_attempts`
--

CREATE TABLE `student_quiz_attempts` (
  `student_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `answers` longtext NOT NULL,
  `started_at` timestamp NULL DEFAULT current_timestamp(),
  `open_count` int(11) NOT NULL DEFAULT 0,
  `deadline` bigint(20) DEFAULT NULL,
  `session_token` varchar(64) DEFAULT NULL,
  `snapshot_json` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_quiz_notification_reads`
--

CREATE TABLE `student_quiz_notification_reads` (
  `notification_read_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 1,
  `read_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_reward_progress`
--

CREATE TABLE `student_reward_progress` (
  `student_id` int(11) NOT NULL,
  `lifetime_xp` int(11) NOT NULL DEFAULT 0,
  `streak` int(11) NOT NULL DEFAULT 0,
  `last_activity` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_reward_progress`
--

INSERT INTO `student_reward_progress` (`student_id`, `lifetime_xp`, `streak`, `last_activity`) VALUES
(9026, 0, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `student_semester_history`
--

CREATE TABLE `student_semester_history` (
  `semester_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `student_number` int(11) DEFAULT NULL,
  `full_name` varchar(120) NOT NULL,
  `college` varchar(100) DEFAULT NULL,
  `program` varchar(100) DEFAULT NULL,
  `section` varchar(60) DEFAULT NULL,
  `semester_xp` int(11) NOT NULL DEFAULT 0,
  `level_xp` int(11) NOT NULL DEFAULT 0,
  `level_num` tinyint(4) NOT NULL,
  `level_name` varchar(40) NOT NULL,
  `avg_score` decimal(5,2) DEFAULT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `rank_section` int(11) DEFAULT NULL,
  `section_total` int(11) DEFAULT NULL,
  `rank_college` int(11) DEFAULT NULL,
  `college_total` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_semester_powerups`
--

CREATE TABLE `student_semester_powerups` (
  `semester_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `level` int(11) NOT NULL,
  `type` varchar(40) NOT NULL,
  `remaining` int(11) NOT NULL DEFAULT 0,
  `permanent` tinyint(1) NOT NULL DEFAULT 0,
  `bonus` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_semester_subject_rank`
--

CREATE TABLE `student_semester_subject_rank` (
  `semester_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `subject` varchar(100) NOT NULL,
  `avg_score` decimal(5,2) NOT NULL,
  `attempts` int(11) NOT NULL,
  `rank_in_subject` int(11) NOT NULL,
  `subject_total` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_system_notifications`
--

CREATE TABLE `student_system_notifications` (
  `notification_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(4) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_wellbeing_followups`
--

CREATE TABLE `student_wellbeing_followups` (
  `student_id` int(11) NOT NULL,
  `status` enum('new','contacted','referred','resolved') NOT NULL DEFAULT 'new',
  `note` varchar(500) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `resolved_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_xp_awards`
--

CREATE TABLE `student_xp_awards` (
  `submission_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `base_xp` int(11) NOT NULL,
  `multiplier` decimal(3,1) NOT NULL DEFAULT 1.0,
  `crown_bonus` int(11) NOT NULL DEFAULT 0,
  `final_xp` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_xp_exports`
--

CREATE TABLE `student_xp_exports` (
  `export_id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `snapshot_json` longtext NOT NULL,
  `snapshot_hash` char(64) NOT NULL,
  `used_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_xp_semesters`
--

CREATE TABLE `student_xp_semesters` (
  `semester_id` int(11) NOT NULL,
  `label` varchar(100) NOT NULL,
  `started_at` datetime NOT NULL DEFAULT current_timestamp(),
  `scheduled_end` date NOT NULL,
  `closed_at` datetime DEFAULT NULL,
  `submission_cutoff` int(11) NOT NULL DEFAULT 0,
  `redemption_cutoff` int(11) NOT NULL DEFAULT 0,
  `use_cutoff` int(11) NOT NULL DEFAULT 0,
  `opened_by` int(11) DEFAULT NULL,
  `closed_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `studybuddy_chats`
--

CREATE TABLE `studybuddy_chats` (
  `chat_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL DEFAULT 'New conversation',
  `subject` varchar(255) NOT NULL DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `studybuddy_messages`
--

CREATE TABLE `studybuddy_messages` (
  `message_id` int(11) NOT NULL,
  `chat_id` int(11) NOT NULL,
  `role` enum('user','assistant') NOT NULL,
  `content` text NOT NULL,
  `request_id` varchar(64) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `syllabus_alerts`
--

CREATE TABLE `syllabus_alerts` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `syllabus_reviews`
--

CREATE TABLE `syllabus_reviews` (
  `id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `syllabus_id` int(11) NOT NULL,
  `fingerprint` char(64) NOT NULL,
  `report` mediumtext DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `questions_snapshot` longtext DEFAULT NULL,
  `rubric_version` int(11) NOT NULL DEFAULT 0,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `syllabus_review_events`
--

CREATE TABLE `syllabus_review_events` (
  `id` int(11) NOT NULL,
  `review_id` int(11) NOT NULL,
  `actor_role` varchar(20) NOT NULL,
  `actor_id` int(11) NOT NULL,
  `action` varchar(30) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` tinyint(1) NOT NULL DEFAULT 1,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `teaching_assignments`
--

CREATE TABLE `teaching_assignments` (
  `assignment_id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `subject_name` varchar(100) NOT NULL,
  `section` varchar(50) NOT NULL,
  `assignment_type` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teaching_assignments`
--

INSERT INTO `teaching_assignments` (`assignment_id`, `instructor_id`, `subject_name`, `section`, `assignment_type`) VALUES
(10, 9118, 'Web Systems and Technologies', 'BSIT 3A', 'Lecture'),
(11, 9118, 'Web Systems and Technologies', 'BSIT 3A', 'Laboratory'),
(12, 9118, 'Database Management Systems', 'BSIT 3A', 'Lecture');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_student_xp`
-- (See below for the actual view)
--
CREATE TABLE `v_student_xp` (
`student_id` int(11)
,`xp` decimal(35,0)
);

-- --------------------------------------------------------

--
-- Table structure for table `xp_semester_snapshot`
--

CREATE TABLE `xp_semester_snapshot` (
  `snapshot_id` int(11) NOT NULL,
  `label` varchar(30) NOT NULL,
  `total_xp` int(11) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `xp_semester_snapshot`
--

INSERT INTO `xp_semester_snapshot` (`snapshot_id`, `label`, `total_xp`, `sort_order`) VALUES
(5, '1st sem · 2024-25', 12400, 1),
(6, '2nd sem · 2024-25', 14100, 2),
(7, '1st sem · 2025-26', 16750, 3),
(8, '2nd sem · 2025-26', 18300, 4);

-- --------------------------------------------------------

--
-- Structure for view `current_student_xp`
--
DROP TABLE IF EXISTS `current_student_xp`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `current_student_xp`  AS SELECT `s`.`student_id` AS `student_id`, coalesce(`q`.`earned_xp`,0) AS `earned_xp`, coalesce(`g`.`bonus_xp`,0) + coalesce(`i`.`instructor_bonus_xp`,0) + coalesce(`m`.`mood_xp`,0) AS `bonus_xp`, coalesce(`r`.`spent_xp`,0) + coalesce(`u`.`spent_xp`,0) AS `spent_xp`, coalesce(`q`.`earned_xp`,0) + coalesce(`g`.`bonus_xp`,0) + coalesce(`i`.`instructor_bonus_xp`,0) + coalesce(`m`.`mood_xp`,0) AS `semester_xp`, greatest(0,coalesce(`q`.`earned_xp`,0) + coalesce(`g`.`bonus_xp`,0) + coalesce(`i`.`instructor_bonus_xp`,0) + coalesce(`m`.`mood_xp`,0) - coalesce(`r`.`spent_xp`,0) - coalesce(`u`.`spent_xp`,0)) AS `xp` FROM ((((((`student` `s` left join (select `quiz_idsubmissions`.`student_id` AS `student_id`,sum(`quiz_idsubmissions`.`xp_earned`) AS `earned_xp` from `quiz_idsubmissions` where `quiz_idsubmissions`.`submission_id` > (select `current_xp_semester`.`submission_cutoff` from `current_xp_semester`) and `quiz_idsubmissions`.`status` in ('submitted','graded') group by `quiz_idsubmissions`.`student_id`) `q` on(`q`.`student_id` = `s`.`student_id`)) left join (select `student_powerup_grants`.`student_id` AS `student_id`,sum(`student_powerup_grants`.`bonus`) AS `bonus_xp` from `student_powerup_grants` group by `student_powerup_grants`.`student_id`) `g` on(`g`.`student_id` = `s`.`student_id`)) left join (select `instructor_student_xp_awards`.`student_id` AS `student_id`,sum(`instructor_student_xp_awards`.`amount`) AS `instructor_bonus_xp` from `instructor_student_xp_awards` where `instructor_student_xp_awards`.`semester_id` = (select `current_xp_semester`.`semester_id` from `current_xp_semester`) group by `instructor_student_xp_awards`.`student_id`) `i` on(`i`.`student_id` = `s`.`student_id`)) left join (select `student_mood_weekly_rewards`.`student_id` AS `student_id`,sum(`student_mood_weekly_rewards`.`xp_awarded`) AS `mood_xp` from `student_mood_weekly_rewards` where `student_mood_weekly_rewards`.`created_at` >= (select `current_xp_semester`.`started_at` from `current_xp_semester`) group by `student_mood_weekly_rewards`.`student_id`) `m` on(`m`.`student_id` = `s`.`student_id`)) left join (select `grade_boost_redemptions`.`student_id` AS `student_id`,sum(`grade_boost_redemptions`.`xp_cost`) AS `spent_xp` from `grade_boost_redemptions` where `grade_boost_redemptions`.`redemption_id` > (select `current_xp_semester`.`redemption_cutoff` from `current_xp_semester`) group by `grade_boost_redemptions`.`student_id`) `r` on(`r`.`student_id` = `s`.`student_id`)) left join (select `student_powerup_uses`.`student_id` AS `student_id`,sum(`student_powerup_uses`.`xp_cost`) AS `spent_xp` from `student_powerup_uses` where `student_powerup_uses`.`use_id` > (select `current_xp_semester`.`use_cutoff` from `current_xp_semester`) group by `student_powerup_uses`.`student_id`) `u` on(`u`.`student_id` = `s`.`student_id`)) ;

-- --------------------------------------------------------

--
-- Structure for view `current_xp_semester`
--
DROP TABLE IF EXISTS `current_xp_semester`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `current_xp_semester`  AS SELECT `student_xp_semesters`.`semester_id` AS `semester_id`, `student_xp_semesters`.`label` AS `label`, `student_xp_semesters`.`started_at` AS `started_at`, `student_xp_semesters`.`scheduled_end` AS `scheduled_end`, `student_xp_semesters`.`closed_at` AS `closed_at`, `student_xp_semesters`.`submission_cutoff` AS `submission_cutoff`, `student_xp_semesters`.`redemption_cutoff` AS `redemption_cutoff`, `student_xp_semesters`.`use_cutoff` AS `use_cutoff`, `student_xp_semesters`.`opened_by` AS `opened_by`, `student_xp_semesters`.`closed_by` AS `closed_by` FROM `student_xp_semesters` WHERE `student_xp_semesters`.`semester_id` = (select max(`student_xp_semesters`.`semester_id`) from `student_xp_semesters`) ;

-- --------------------------------------------------------

--
-- Structure for view `mood_semesters`
--
DROP TABLE IF EXISTS `mood_semesters`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `mood_semesters`  AS SELECT `student_xp_semesters`.`semester_id` AS `semester_id`, `student_xp_semesters`.`label` AS `label`, `student_xp_semesters`.`started_at` AS `started_at`, `student_xp_semesters`.`closed_at` AS `ended_at` FROM `student_xp_semesters` ;

-- --------------------------------------------------------

--
-- Structure for view `v_student_xp`
--
DROP TABLE IF EXISTS `v_student_xp`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_student_xp`  AS SELECT `s`.`student_id` AS `student_id`, coalesce(`c`.`semester_xp`,0) AS `xp` FROM (`student` `s` left join `current_student_xp` `c` on(`c`.`student_id` = `s`.`student_id`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admin_id`);

--
-- Indexes for table `ai_pending_requests`
--
ALTER TABLE `ai_pending_requests`
  ADD PRIMARY KEY (`owner_key`,`request_key`);

--
-- Indexes for table `ai_review_sets`
--
ALTER TABLE `ai_review_sets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `context_key` (`scope`,`fingerprint`),
  ADD KEY `owner_key` (`role`,`owner_id`);

--
-- Indexes for table `ai_review_versions`
--
ALTER TABLE `ai_review_versions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `version_key` (`set_id`,`version`);

--
-- Indexes for table `ai_usage_limits`
--
ALTER TABLE `ai_usage_limits`
  ADD PRIMARY KEY (`owner_key`,`usage_day`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`announcement_id`);

--
-- Indexes for table `flags`
--
ALTER TABLE `flags`
  ADD PRIMARY KEY (`flag_id`);

--
-- Indexes for table `game_questions`
--
ALTER TABLE `game_questions`
  ADD PRIMARY KEY (`question_id`),
  ADD KEY `idx_game_instructor` (`instructor_id`),
  ADD KEY `idx_game_section` (`section`),
  ADD KEY `idx_game_topic` (`topic`),
  ADD KEY `idx_game_mode` (`game_mode`);

--
-- Indexes for table `grade_boost_redemptions`
--
ALTER TABLE `grade_boost_redemptions`
  ADD PRIMARY KEY (`redemption_id`),
  ADD KEY `idx_boost_submission` (`submission_id`),
  ADD KEY `idx_boost_student` (`student_id`),
  ADD KEY `idx_boost_quiz` (`quiz_id`);

--
-- Indexes for table `instructor`
--
ALTER TABLE `instructor`
  ADD PRIMARY KEY (`instructor_id`);

--
-- Indexes for table `instructor_notifications`
--
ALTER TABLE `instructor_notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD UNIQUE KEY `unique_submission_notification` (`submission_id`);

--
-- Indexes for table `instructor_quiz_alignment_evaluations`
--
ALTER TABLE `instructor_quiz_alignment_evaluations`
  ADD PRIMARY KEY (`evaluation_id`),
  ADD UNIQUE KEY `uq_quiz_alignment` (`quiz_id`),
  ADD UNIQUE KEY `unique_quiz_alignment` (`quiz_id`),
  ADD KEY `idx_alignment_instructor` (`instructor_id`);

--
-- Indexes for table `instructor_quiz_rewards`
--
ALTER TABLE `instructor_quiz_rewards`
  ADD PRIMARY KEY (`reward_id`),
  ADD UNIQUE KEY `uq_quiz_reward_type` (`quiz_id`,`reward_type`),
  ADD KEY `idx_instructor_reward` (`instructor_id`);

--
-- Indexes for table `instructor_semester_history`
--
ALTER TABLE `instructor_semester_history`
  ADD PRIMARY KEY (`semester_id`,`instructor_id`);

--
-- Indexes for table `instructor_student_xp_awards`
--
ALTER TABLE `instructor_student_xp_awards`
  ADD PRIMARY KEY (`award_id`),
  ADD KEY `student_semester` (`student_id`,`semester_id`),
  ADD KEY `instructor_awards` (`instructor_id`,`awarded_at`);

--
-- Indexes for table `instructor_syllabi`
--
ALTER TABLE `instructor_syllabi`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `login_rate_limits`
--
ALTER TABLE `login_rate_limits`
  ADD PRIMARY KEY (`bucket`);

--
-- Indexes for table `maintenance_state`
--
ALTER TABLE `maintenance_state`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `old_current_student_xp`
--
ALTER TABLE `old_current_student_xp`
  ADD PRIMARY KEY (`student_id`);

--
-- Indexes for table `old_current_xp_semester`
--
ALTER TABLE `old_current_xp_semester`
  ADD PRIMARY KEY (`semester_id`);

--
-- Indexes for table `old_mood_semesters`
--
ALTER TABLE `old_mood_semesters`
  ADD PRIMARY KEY (`semester_id`),
  ADD KEY `idx_open` (`ended_at`);

--
-- Indexes for table `quizzes`
--
ALTER TABLE `quizzes`
  ADD PRIMARY KEY (`quiz_id`);

--
-- Indexes for table `quiz_idsubmissions`
--
ALTER TABLE `quiz_idsubmissions`
  ADD PRIMARY KEY (`submission_id`),
  ADD KEY `quiz_id` (`quiz_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `quiz_reviewer_settings`
--
ALTER TABLE `quiz_reviewer_settings`
  ADD PRIMARY KEY (`quiz_id`);

--
-- Indexes for table `quiz_submission_snapshots`
--
ALTER TABLE `quiz_submission_snapshots`
  ADD PRIMARY KEY (`submission_id`);

--
-- Indexes for table `schema_migrations`
--
ALTER TABLE `schema_migrations`
  ADD PRIMARY KEY (`name`);

--
-- Indexes for table `semester_close_confirmations`
--
ALTER TABLE `semester_close_confirmations`
  ADD PRIMARY KEY (`request_id`,`instructor_id`);

--
-- Indexes for table `semester_close_requests`
--
ALTER TABLE `semester_close_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `student`
--
ALTER TABLE `student`
  ADD PRIMARY KEY (`student_id`);

--
-- Indexes for table `student_announcement_notification_reads`
--
ALTER TABLE `student_announcement_notification_reads`
  ADD PRIMARY KEY (`student_id`,`announcement_id`);

--
-- Indexes for table `student_mood_checkins`
--
ALTER TABLE `student_mood_checkins`
  ADD PRIMARY KEY (`checkin_id`),
  ADD UNIQUE KEY `uq_login_per_day` (`student_id`,`login_date`),
  ADD UNIQUE KEY `uq_quiz_checkin` (`submission_id`),
  ADD KEY `idx_student_date` (`student_id`,`created_at`),
  ADD KEY `idx_quiz` (`quiz_id`);

--
-- Indexes for table `student_mood_weekly_rewards`
--
ALTER TABLE `student_mood_weekly_rewards`
  ADD PRIMARY KEY (`student_id`,`week_start`);

--
-- Indexes for table `student_notification_dismissals`
--
ALTER TABLE `student_notification_dismissals`
  ADD PRIMARY KEY (`student_id`,`notification_type`,`notification_id`);

--
-- Indexes for table `student_powerup_grants`
--
ALTER TABLE `student_powerup_grants`
  ADD PRIMARY KEY (`student_id`,`level`),
  ADD UNIQUE KEY `student_id` (`student_id`,`type`);

--
-- Indexes for table `student_powerup_uses`
--
ALTER TABLE `student_powerup_uses`
  ADD PRIMARY KEY (`use_id`),
  ADD UNIQUE KEY `student_id` (`student_id`,`quiz_id`,`question_index`,`type`);

--
-- Indexes for table `student_quiz_attempts`
--
ALTER TABLE `student_quiz_attempts`
  ADD PRIMARY KEY (`student_id`,`quiz_id`);

--
-- Indexes for table `student_quiz_notification_reads`
--
ALTER TABLE `student_quiz_notification_reads`
  ADD PRIMARY KEY (`notification_read_id`),
  ADD UNIQUE KEY `unique_student_quiz` (`student_id`,`quiz_id`);

--
-- Indexes for table `student_reward_progress`
--
ALTER TABLE `student_reward_progress`
  ADD PRIMARY KEY (`student_id`);

--
-- Indexes for table `student_semester_history`
--
ALTER TABLE `student_semester_history`
  ADD PRIMARY KEY (`semester_id`,`student_id`),
  ADD KEY `idx_student` (`student_id`);

--
-- Indexes for table `student_semester_powerups`
--
ALTER TABLE `student_semester_powerups`
  ADD PRIMARY KEY (`semester_id`,`student_id`,`level`);

--
-- Indexes for table `student_semester_subject_rank`
--
ALTER TABLE `student_semester_subject_rank`
  ADD PRIMARY KEY (`semester_id`,`student_id`,`subject`);

--
-- Indexes for table `student_system_notifications`
--
ALTER TABLE `student_system_notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `student_feed` (`student_id`,`created_at`);

--
-- Indexes for table `student_wellbeing_followups`
--
ALTER TABLE `student_wellbeing_followups`
  ADD PRIMARY KEY (`student_id`);

--
-- Indexes for table `student_xp_awards`
--
ALTER TABLE `student_xp_awards`
  ADD PRIMARY KEY (`submission_id`);

--
-- Indexes for table `student_xp_exports`
--
ALTER TABLE `student_xp_exports`
  ADD PRIMARY KEY (`export_id`),
  ADD KEY `semester_exports` (`semester_id`);

--
-- Indexes for table `student_xp_semesters`
--
ALTER TABLE `student_xp_semesters`
  ADD PRIMARY KEY (`semester_id`);

--
-- Indexes for table `studybuddy_chats`
--
ALTER TABLE `studybuddy_chats`
  ADD PRIMARY KEY (`chat_id`),
  ADD KEY `student_history` (`student_id`,`updated_at`);

--
-- Indexes for table `studybuddy_messages`
--
ALTER TABLE `studybuddy_messages`
  ADD PRIMARY KEY (`message_id`),
  ADD UNIQUE KEY `request_role` (`chat_id`,`request_id`,`role`);

--
-- Indexes for table `syllabus_alerts`
--
ALTER TABLE `syllabus_alerts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `syllabus_reviews`
--
ALTER TABLE `syllabus_reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `revision` (`quiz_id`,`syllabus_id`,`fingerprint`);

--
-- Indexes for table `syllabus_review_events`
--
ALTER TABLE `syllabus_review_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `review_id` (`review_id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `teaching_assignments`
--
ALTER TABLE `teaching_assignments`
  ADD PRIMARY KEY (`assignment_id`),
  ADD KEY `instructor_id` (`instructor_id`);

--
-- Indexes for table `xp_semester_snapshot`
--
ALTER TABLE `xp_semester_snapshot`
  ADD PRIMARY KEY (`snapshot_id`),
  ADD UNIQUE KEY `uq_label` (`label`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `ai_review_sets`
--
ALTER TABLE `ai_review_sets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=601;

--
-- AUTO_INCREMENT for table `ai_review_versions`
--
ALTER TABLE `ai_review_versions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=427;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `announcement_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `flags`
--
ALTER TABLE `flags`
  MODIFY `flag_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `game_questions`
--
ALTER TABLE `game_questions`
  MODIFY `question_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `grade_boost_redemptions`
--
ALTER TABLE `grade_boost_redemptions`
  MODIFY `redemption_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `instructor`
--
ALTER TABLE `instructor`
  MODIFY `instructor_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9120;

--
-- AUTO_INCREMENT for table `instructor_notifications`
--
ALTER TABLE `instructor_notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT for table `instructor_quiz_alignment_evaluations`
--
ALTER TABLE `instructor_quiz_alignment_evaluations`
  MODIFY `evaluation_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `instructor_quiz_rewards`
--
ALTER TABLE `instructor_quiz_rewards`
  MODIFY `reward_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=176;

--
-- AUTO_INCREMENT for table `instructor_student_xp_awards`
--
ALTER TABLE `instructor_student_xp_awards`
  MODIFY `award_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `instructor_syllabi`
--
ALTER TABLE `instructor_syllabi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `old_mood_semesters`
--
ALTER TABLE `old_mood_semesters`
  MODIFY `semester_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `quizzes`
--
ALTER TABLE `quizzes`
  MODIFY `quiz_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9227;

--
-- AUTO_INCREMENT for table `quiz_idsubmissions`
--
ALTER TABLE `quiz_idsubmissions`
  MODIFY `submission_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9337;

--
-- AUTO_INCREMENT for table `semester_close_requests`
--
ALTER TABLE `semester_close_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `student`
--
ALTER TABLE `student`
  MODIFY `student_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9027;

--
-- AUTO_INCREMENT for table `student_mood_checkins`
--
ALTER TABLE `student_mood_checkins`
  MODIFY `checkin_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_powerup_uses`
--
ALTER TABLE `student_powerup_uses`
  MODIFY `use_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `student_quiz_notification_reads`
--
ALTER TABLE `student_quiz_notification_reads`
  MODIFY `notification_read_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `student_system_notifications`
--
ALTER TABLE `student_system_notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- AUTO_INCREMENT for table `student_xp_exports`
--
ALTER TABLE `student_xp_exports`
  MODIFY `export_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `student_xp_semesters`
--
ALTER TABLE `student_xp_semesters`
  MODIFY `semester_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `studybuddy_chats`
--
ALTER TABLE `studybuddy_chats`
  MODIFY `chat_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `studybuddy_messages`
--
ALTER TABLE `studybuddy_messages`
  MODIFY `message_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `syllabus_alerts`
--
ALTER TABLE `syllabus_alerts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `syllabus_reviews`
--
ALTER TABLE `syllabus_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=892;

--
-- AUTO_INCREMENT for table `syllabus_review_events`
--
ALTER TABLE `syllabus_review_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `teaching_assignments`
--
ALTER TABLE `teaching_assignments`
  MODIFY `assignment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `xp_semester_snapshot`
--
ALTER TABLE `xp_semester_snapshot`
  MODIFY `snapshot_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `studybuddy_messages`
--
ALTER TABLE `studybuddy_messages`
  ADD CONSTRAINT `studybuddy_chat_messages` FOREIGN KEY (`chat_id`) REFERENCES `studybuddy_chats` (`chat_id`) ON DELETE CASCADE;

--
-- Constraints for table `teaching_assignments`
--
ALTER TABLE `teaching_assignments`
  ADD CONSTRAINT `teaching_assignments_ibfk_1` FOREIGN KEY (`instructor_id`) REFERENCES `instructor` (`instructor_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
