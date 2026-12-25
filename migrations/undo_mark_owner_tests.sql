-- Undo migrations/mark_owner_tests.sql: puts the two gifts and the
-- "raised elsewhere" amount back exactly as they were.
UPDATE donations SET is_test = 0 WHERE id IN (2, 4);
UPDATE settings SET setting_value = '2500' WHERE setting_key = 'fundraising_offline_total';
