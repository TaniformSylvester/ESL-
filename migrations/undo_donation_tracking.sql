-- ============================================================================
-- Undo migrations/add_donation_tracking.sql
-- ============================================================================
-- Upload the OLD code first, then run this. (The new code checks for these
-- before using them, but the old code is what you are going back to.)
-- Removes the test markers and the anonymous ask counts. No gift is deleted.
-- ============================================================================

DROP TABLE IF EXISTS donation_events;

ALTER TABLE donations
    DROP KEY idx_donations_real,
    DROP COLUMN is_test;
