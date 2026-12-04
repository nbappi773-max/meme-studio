-- ============================================================================
-- Meme Studio — migration 005 (M5). Manual payments: duplicate flag +
-- early-renewal setting. Import AFTER schema.sql + seed.sql.
--
-- 1. payments.duplicate_flag (FR-PAY-03): the M1 schema has no column for
--    the duplicate-transaction flag that PaymentService::submit() must set,
--    so this migration adds it. 1 = this transaction ID was already used
--    by a pending or confirmed payment. The payment is still saved —
--    the flag only warns the Admin before confirming.
-- 2. settings.renew_from_current_expiry (PRD §10.3): Admin setting for
--    early renewal — 1 (default) = a renewal period starts from the
--    current expiry; 0 = it starts from the confirmation date (remaining
--    days are then forfeited). PaymentService::confirm() reads it.
--
-- D15 NOTE (plan limits, finalised at M5): the M1 seed limits are KEPT
-- UNCHANGED — Starter 1 staff / 1 GB / 200 jobs-mo / 500 customers,
-- Pro 3 / 2 GB / 500 / 1500, Business 5 / 3 GB / unlimited / unlimited.
-- Reasons: the steps are proportionate (200 jobs/mo is ~7 counter jobs a
-- day for a one-person shop; 500 is ~17 a day); storage stays capped even
-- on Business because storage is a real server cost, while jobs and
-- customers are cheap rows. No plans-table change is made here.
--
-- Idempotent: safe to run twice. DOWN (rollback): run the two statements
-- in the commented block at the end of this file.
-- ============================================================================

SET NAMES utf8mb4;

-- 1. duplicate_flag (idempotent ADD COLUMN via INFORMATION_SCHEMA guard).
SET @col_exists := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments'
      AND COLUMN_NAME = 'duplicate_flag'
);
SET @ddl := IF(@col_exists = 0,
    'ALTER TABLE payments ADD COLUMN duplicate_flag TINYINT(1) NOT NULL DEFAULT 0 COMMENT ''1 = transaction ID already used by a pending/confirmed payment (FR-PAY-03)'' AFTER transaction_id, ADD KEY idx_payments_duplicate (duplicate_flag)',
    'SELECT 1');
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2. Early-renewal setting (default 1 = renew from current expiry).
INSERT INTO settings (`key`, `value`, `group`) VALUES
('renew_from_current_expiry', '1', 'trial')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), `group` = VALUES(`group`);

-- ============================================================================
-- DOWN (rollback — run manually, in this order):
--   ALTER TABLE payments DROP KEY idx_payments_duplicate, DROP COLUMN duplicate_flag;
--   DELETE FROM settings WHERE `key` = 'renew_from_current_expiry';
-- ============================================================================
