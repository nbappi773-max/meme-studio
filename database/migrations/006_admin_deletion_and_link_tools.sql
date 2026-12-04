-- ============================================================================
-- Meme Studio — migration 006 (M6, Admin panel)
-- PRD v3.1 FINAL FR-ADMIN-02 (D14: 7-day deletion notice), FR-ADMIN-10
-- (link tools: framed view or new tab).
--
-- Why this migration exists (schema.sql truly lacks these two things):
--   1. shops has no place to record a pending deletion: the notice date,
--      the scheduled deletion date and the reason. Without them the 7-day
--      notice period (D14) cannot be enforced or shown, and the shop
--      cannot export its data "in that period" because the period itself
--      is not stored anywhere.
--   2. tools has type/link_url but no open-mode: FR-ADMIN-10 requires the
--      panel to open a link tool "in a framed view or a new tab according
--      to the entry's setting". There is no column holding that setting.
-- No other schema change is needed: shops, plans, payments,
-- payment_methods, tools, templates, template_categories, settings,
-- activity_logs, notices, announcements and mail_logs already exist.
-- ============================================================================

SET NAMES utf8mb4;

ALTER TABLE shops
    ADD COLUMN delete_notice_at DATETIME NULL COMMENT 'When the deletion notice was sent (D14)',
    ADD COLUMN delete_scheduled_at DATETIME NULL COMMENT 'Earliest date the shop may be deleted (notice + delete_notice_days)',
    ADD COLUMN delete_reason TEXT NULL COMMENT 'Reason given with the deletion notice (FR-ADMIN-02)';

ALTER TABLE shops ADD KEY idx_shops_delete_scheduled (delete_scheduled_at);

ALTER TABLE tools
    ADD COLUMN link_open_mode VARCHAR(20) NOT NULL DEFAULT 'new_tab'
    COMMENT 'frame | new_tab — how a link tool opens (FR-ADMIN-10)';

-- New settings keys used by the Admin Settings screen (M6). SMTP password
-- is deliberately NOT here — it lives only in .env (FR-MAIL-01).
INSERT INTO settings (`key`, `value`, `group`) VALUES
('site_logo', '', 'general'),
('landing_subheadline_en', '', 'content'),
('landing_subheadline_bn', '', 'content'),
('gov_signature_kb_target', '50', 'tools'),
('renew_early_from_current_expiry', '1', 'trial')
ON DUPLICATE KEY UPDATE `group` = VALUES(`group`);
