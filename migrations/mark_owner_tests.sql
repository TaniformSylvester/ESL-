-- ============================================================================
-- Mark the owner's two test gifts and clear the hand-typed "raised elsewhere"
-- ============================================================================
-- Run AFTER migrations/add_donation_tracking.sql.
--
-- Step 1 (look first). Must show exactly these two rows, both 'approved':
--   #2  2026-12-20 04:10:35  stripe  20.00 THB  donor "Moh"
--   #4  2026-12-20 05:22:09  stripe  50.00 THB  no name
-- If it shows anything else, stop.
SELECT id, created_at, method, amount, status, donor_name, is_test
FROM donations WHERE id IN (2, 4);

-- Step 2. Mark them as tests. Nothing is deleted.
UPDATE donations SET is_test = 1
WHERE id IN (2, 4) AND method = 'stripe' AND status = 'approved';

-- Step 3. "Raised elsewhere" was 2500 and was not a real gift.
UPDATE settings SET setting_value = '0' WHERE setting_key = 'fundraising_offline_total';

-- Check: both rows show is_test = 1, and the public total is now 0.
SELECT id, amount, is_test FROM donations WHERE id IN (2, 4);
SELECT setting_value FROM settings WHERE setting_key = 'fundraising_offline_total';
