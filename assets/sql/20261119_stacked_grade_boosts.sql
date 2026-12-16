SET @gable_migration_sql = IF(
    EXISTS(
        SELECT 1
        FROM information_schema.statistics
        WHERE table_schema = DATABASE()
          AND table_name = 'grade_boost_redemptions'
          AND index_name = 'uq_boost_submission'
    ),
    'ALTER TABLE grade_boost_redemptions DROP INDEX uq_boost_submission',
    'SELECT 1'
);
PREPARE gable_migration_stmt FROM @gable_migration_sql;
EXECUTE gable_migration_stmt;
DEALLOCATE PREPARE gable_migration_stmt;

SET @gable_migration_sql = IF(
    EXISTS(
        SELECT 1
        FROM information_schema.statistics
        WHERE table_schema = DATABASE()
          AND table_name = 'grade_boost_redemptions'
          AND index_name = 'idx_boost_submission'
          AND non_unique = 0
    ),
    'ALTER TABLE grade_boost_redemptions DROP INDEX idx_boost_submission',
    'SELECT 1'
);
PREPARE gable_migration_stmt FROM @gable_migration_sql;
EXECUTE gable_migration_stmt;
DEALLOCATE PREPARE gable_migration_stmt;

SET @gable_migration_sql = IF(
    NOT EXISTS(
        SELECT 1
        FROM information_schema.statistics
        WHERE table_schema = DATABASE()
          AND table_name = 'grade_boost_redemptions'
          AND index_name = 'idx_boost_submission'
    ),
    'ALTER TABLE grade_boost_redemptions ADD INDEX idx_boost_submission (submission_id)',
    'SELECT 1'
);
PREPARE gable_migration_stmt FROM @gable_migration_sql;
EXECUTE gable_migration_stmt;
DEALLOCATE PREPARE gable_migration_stmt;
