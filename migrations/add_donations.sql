-- ============================================================================
-- TeachLuma: donations ("Support TeachLuma" fundraising page)
-- ============================================================================
-- Additive only: adds one new table. Nothing existing is altered or dropped.
-- Run once in phpMyAdmin (select the TeachLuma database > SQL tab > paste > Go).
--
-- What it does
--   * donations: one row per gift made on support.php.
--       - PromptPay QR gifts arrive as 'pending' with the donor's slip, and
--         count towards the goal once an admin approves them
--         (Admin > Donations).
--       - Card gifts through Stripe are created as 'pending' when the
--         checkout starts and flip to 'approved' automatically when Stripe
--         confirms the payment (stripe/webhook.php).
--   * Donors don't need an account. user_id is filled in when they were
--     signed in.
--
-- The fundraising goal, an "already raised elsewhere" amount and the
-- free-for-everyone switch live in the settings table (Admin > Settings),
-- so they need no migration.
--
-- Rollback (removes all donation records):
--   DROP TABLE donations;
-- ============================================================================

CREATE TABLE IF NOT EXISTS donations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    donor_name VARCHAR(100) NULL,
    donor_email VARCHAR(255) NULL,
    amount DECIMAL(10,2) NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'THB',
    method ENUM('promptpay','stripe') NOT NULL,
    message VARCHAR(300) NULL,
    show_name TINYINT(1) NOT NULL DEFAULT 0,
    slip_path VARCHAR(255) NULL,
    stripe_session_id VARCHAR(255) NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    admin_note VARCHAR(255) NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_donations_stripe_session (stripe_session_id),
    KEY idx_donations_status (status, created_at),
    KEY idx_donations_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
