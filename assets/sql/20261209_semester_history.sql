-- End-of-semester history for students and instructors (written when a semester is closed).
CREATE TABLE IF NOT EXISTS student_semester_history (
  semester_id    INT(11) NOT NULL,
  student_id     INT(11) NOT NULL,
  student_number INT(11) NULL,
  full_name      VARCHAR(120) NOT NULL,
  college        VARCHAR(100) NULL,
  program        VARCHAR(100) NULL,
  section        VARCHAR(60) NULL,
  semester_xp    INT(11) NOT NULL DEFAULT 0,
  level_xp       INT(11) NOT NULL DEFAULT 0,
  level_num      TINYINT NOT NULL,
  level_name     VARCHAR(40) NOT NULL,
  avg_score      DECIMAL(5,2) NULL,
  attempts       INT(11) NOT NULL DEFAULT 0,
  rank_section   INT(11) NULL, section_total INT(11) NULL,
  rank_college   INT(11) NULL, college_total INT(11) NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (semester_id, student_id),
  KEY idx_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_semester_subject_rank (
  semester_id     INT(11) NOT NULL,
  student_id      INT(11) NOT NULL,
  subject         VARCHAR(100) NOT NULL,
  avg_score       DECIMAL(5,2) NOT NULL,
  attempts        INT(11) NOT NULL,
  rank_in_subject INT(11) NOT NULL,
  subject_total   INT(11) NOT NULL,
  PRIMARY KEY (semester_id, student_id, subject)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_semester_powerups (
  semester_id INT(11) NOT NULL,
  student_id  INT(11) NOT NULL,
  level       INT(11) NOT NULL,
  type        VARCHAR(40) NOT NULL,
  remaining   INT(11) NOT NULL DEFAULT 0,
  permanent   TINYINT(1) NOT NULL DEFAULT 0,
  bonus       INT(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (semester_id, student_id, level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS instructor_semester_history (
  semester_id      INT(11) NOT NULL,
  instructor_id    INT(11) NOT NULL,
  full_name        VARCHAR(120) NOT NULL,
  college          VARCHAR(100) NULL,
  program          VARCHAR(100) NULL,
  teaching_exp     INT(11) NOT NULL DEFAULT 0,
  level_num        TINYINT NOT NULL,
  level_name       VARCHAR(40) NOT NULL,
  grade            VARCHAR(5) NULL,
  course_alignment TINYINT UNSIGNED NULL,
  rank_overall     INT(11) NULL, overall_total INT(11) NULL,
  rank_college     INT(11) NULL, college_total INT(11) NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (semester_id, instructor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
