-- Instructor confirmation workflow before a semester can be closed.
CREATE TABLE IF NOT EXISTS semester_close_requests (
  request_id       INT(11) NOT NULL AUTO_INCREMENT,
  semester_id      INT(11) NOT NULL,
  next_label       VARCHAR(60) NULL,
  message          VARCHAR(500) NULL,
  due_date         DATE NULL,
  status           ENUM('open','completed','cancelled') NOT NULL DEFAULT 'open',
  requested_by     INT(11) NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_reminded_at DATETIME NULL,
  closed_at        DATETIME NULL,
  PRIMARY KEY (request_id),
  KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS semester_close_confirmations (
  request_id    INT(11) NOT NULL,
  instructor_id INT(11) NOT NULL,
  confirmed_at  DATETIME NULL,
  revoked_at    DATETIME NULL,
  PRIMARY KEY (request_id, instructor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mood analytics use the same semesters as the XP system.
CREATE OR REPLACE VIEW mood_semesters AS
SELECT semester_id, label, started_at, closed_at AS ended_at FROM student_xp_semesters;
