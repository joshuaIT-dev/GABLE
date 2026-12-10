SET @drop_xp = (SELECT IF(COUNT(*) > 0, 'DROP TABLE current_student_xp', 'DO 0')
                FROM information_schema.TABLES
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'current_student_xp' AND TABLE_TYPE = 'BASE TABLE');
PREPARE stmt FROM @drop_xp; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @drop_sem = (SELECT IF(COUNT(*) > 0, 'DROP TABLE current_xp_semester', 'DO 0')
                 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'current_xp_semester' AND TABLE_TYPE = 'BASE TABLE');
PREPARE stmt FROM @drop_sem; EXECUTE stmt; DEALLOCATE PREPARE stmt;