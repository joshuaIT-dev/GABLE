-- Mood check-ins, weekly participation rewards, and admin follow-ups.
CREATE TABLE IF NOT EXISTS student_mood_checkins (
  checkin_id    INT(11) NOT NULL AUTO_INCREMENT,
  student_id    INT(11) NOT NULL,
  context       ENUM('login','quiz') NOT NULL,
  mood          TINYINT(1) NOT NULL,
  quiz_id       INT(11) NULL,
  submission_id INT(11) NULL,
  score_at_time DECIMAL(5,2) NULL,
  login_date    DATE NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (checkin_id),
  UNIQUE KEY uq_login_per_day (student_id, login_date),
  UNIQUE KEY uq_quiz_checkin (submission_id),
  KEY idx_student_date (student_id, created_at),
  KEY idx_quiz (quiz_id),
  CONSTRAINT chk_mood CHECK (mood BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_mood_weekly_rewards (
  student_id INT(11) NOT NULL,
  week_start DATE NOT NULL,
  xp_awarded INT(11) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (student_id, week_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_wellbeing_followups (
  student_id  INT(11) NOT NULL,
  status      ENUM('new','contacted','referred','resolved') NOT NULL DEFAULT 'new',
  note        VARCHAR(500) NULL,
  updated_by  INT(11) NULL,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  resolved_at DATETIME NULL,
  PRIMARY KEY (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
