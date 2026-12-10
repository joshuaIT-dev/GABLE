-- Idempotent version: safe on databases where the index change was already applied.
ALTER TABLE grade_boost_redemptions
    DROP INDEX IF EXISTS uq_boost_submission,
    ADD INDEX IF NOT EXISTS idx_boost_submission (submission_id);
