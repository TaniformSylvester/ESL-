-- ============================================================================
-- TeachLuma: honest donation totals + measuring the after-download ask
-- ============================================================================
-- Additive only. Nothing is deleted and no existing column is changed.
-- Run once in phpMyAdmin (TeachLuma database > SQL tab > paste > Go),
-- BEFORE uploading the new code. The current code ignores both additions,
-- so the live site keeps working between the two steps.
--
-- 1. donations.is_test: 1 = a test payment. Test gifts stay in the table
--    (and in Admin > Donations, with a "Test" badge) but are left out of
--    every public total, count and supporters list, and out of
--    Admin > Donation stats. Card gifts made while Stripe is in test mode
--    are marked automatically.
--
-- 2. donation_events: anonymous counts from the after-download message.
--    Only three kinds of row: ask_shown, ask_amount_click (with the amount,
--    or NULL for "Other amount") and ask_maybe_later. No user, email, IP
--    address or browser details.
--
-- Undo: migrations/undo_donation_tracking.sql (upload the old code first).
-- ============================================================================

ALTER TABLE donations
    ADD COLUMN is_test TINYINT(1) NOT NULL DEFAULT 0 AFTER status,
    ADD KEY idx_donations_real (is_test, status, created_at);

CREATE TABLE IF NOT EXISTS donation_events (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    event VARCHAR(32) NOT NULL,
    amount INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_donation_events (event, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
