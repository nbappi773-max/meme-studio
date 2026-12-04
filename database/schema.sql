-- ============================================================================
-- Meme Studio — FULL database schema (M1)
-- PRD v3.1 FINAL §14, ARCHITECTURE.md §5. MySQL 8 / MariaDB 10.6+.
-- utf8mb4_unicode_ci, InnoDB everywhere. Every shop-owned table carries
-- shop_id with an FK + index. Prepared statements only in code.
--
-- ADDITIONS vs PRD §14 (the PRD requires these records but §14 omits the
-- table — documented here per ARCH §5, do not remove):
--   announcements  — FR-ADMIN-07: Admin notices shown on every shop dashboard.
--   mail_logs      — FR-MAIL-03: failed email sends, visible in Admin.
--   password_resets — FR-SHOP-02: forgot-password tokens (hashed, 60 min).
--
-- FK CYCLE NOTE: shops.owner_user_id <-> users.shop_id is a real cycle.
-- shops is therefore created WITHOUT its owner/plan FKs; users is created
-- next; the shops FKs are added with ALTER TABLE at the end of this file.
-- FK policy (ARCH §5): ON DELETE CASCADE only where the PRD says deleting a
-- parent deletes its children (customer -> work_outputs / files, job ->
-- job_items); otherwise RESTRICT (shops, plans, subscriptions, payments
-- are never silently cascade-deleted) or SET NULL (audit references).
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+06:00';
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------- roles ----
CREATE TABLE IF NOT EXISTS roles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL COMMENT 'super_admin | shop_owner | staff',
    display_name_en VARCHAR(100) NOT NULL,
    display_name_bn VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------- permissions ----
CREATE TABLE IF NOT EXISTS permissions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `key` VARCHAR(100) NOT NULL COMMENT 'e.g. customers.manage, admin.payments',
    description_en VARCHAR(255) NULL,
    description_bn VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_permissions_key (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------- role_permissions ----
CREATE TABLE IF NOT EXISTS role_permissions (
    role_id BIGINT UNSIGNED NOT NULL,
    permission_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_rp_permission FOREIGN KEY (permission_id) REFERENCES permissions (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- plans ----
CREATE TABLE IF NOT EXISTS plans (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(50) NOT NULL COMMENT 'starter | pro | business',
    name_en VARCHAR(100) NOT NULL,
    name_bn VARCHAR(100) NOT NULL,
    price_6mo DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    price_1yr DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    discount_percent INT NOT NULL DEFAULT 15 COMMENT '1-year discount vs 2x 6mo (D3)',
    max_staff INT NOT NULL DEFAULT 1 COMMENT '0 = unlimited (use 0, never NULL, for limits)',
    max_storage_gb DECIMAL(6,2) NOT NULL DEFAULT 1.00,
    max_jobs_per_month INT NOT NULL DEFAULT 200 COMMENT '0 = unlimited',
    max_customers INT NOT NULL DEFAULT 500 COMMENT '0 = unlimited',
    features JSON NULL COMMENT 'Feature switches, e.g. {"pdf_suite": true, "bijoy": true, "bulk": true}',
    support_level VARCHAR(50) NULL COMMENT 'Label only in the MVP',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    display_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_plans_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------ payment_methods ----
CREATE TABLE IF NOT EXISTS payment_methods (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL COMMENT 'bKash | Nagad | Upay | Rocket',
    slug VARCHAR(50) NOT NULL,
    receiving_number VARCHAR(50) NULL COMMENT 'Admin-filled; NEVER seeded with a real number',
    instructions TEXT NULL,
    is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    display_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payment_methods_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- tools ----
CREATE TABLE IF NOT EXISTS tools (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `key` VARCHAR(50) NOT NULL COMMENT 'ARCH §7 tool key, e.g. passport, pdf_merge',
    name_en VARCHAR(100) NOT NULL,
    name_bn VARCHAR(100) NOT NULL,
    description_en VARCHAR(255) NULL,
    description_bn VARCHAR(255) NULL,
    icon_library VARCHAR(20) NOT NULL DEFAULT 'lucide' COMMENT 'lucide | fontawesome (FR-ICON-05)',
    icon_name VARCHAR(100) NOT NULL COMMENT 'Lucide name (e.g. camera) or FA classes (e.g. fa-solid fa-gear)',
    route VARCHAR(255) NOT NULL COMMENT 'Internal ?route= path, e.g. shop/tools/passport',
    type VARCHAR(20) NOT NULL DEFAULT 'built-in' COMMENT 'built-in | link (FR-ADMIN-10)',
    link_url VARCHAR(500) NULL COMMENT 'Only for type=link; never receives customer files',
    display_order INT NOT NULL DEFAULT 0,
    published TINYINT(1) NOT NULL DEFAULT 1,
    plans JSON NOT NULL COMMENT 'Plan ids that include this tool, e.g. [1,2,3]',
    trial_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tools_key (`key`),
    KEY idx_tools_published (published, display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------- template_categories ----
CREATE TABLE IF NOT EXISTS template_categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name_en VARCHAR(100) NOT NULL,
    name_bn VARCHAR(100) NOT NULL,
    icon_library VARCHAR(20) NOT NULL DEFAULT 'lucide',
    icon_name VARCHAR(100) NOT NULL DEFAULT 'layout-template',
    display_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------- settings ----
CREATE TABLE IF NOT EXISTS settings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `key` VARCHAR(100) NOT NULL,
    `value` TEXT NULL,
    `group` VARCHAR(50) NULL COMMENT 'general | trial | payments | email | tools | content | roles',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_settings_key (`key`),
    KEY idx_settings_group (`group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- shops ----
-- Created WITHOUT owner_user_id / current_plan_id FKs (cycle — see header).
CREATE TABLE IF NOT EXISTS shops (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    owner_user_id BIGINT UNSIGNED NULL,
    name VARCHAR(200) NOT NULL,
    address VARCHAR(500) NULL,
    phone VARCHAR(30) NULL,
    logo_path VARCHAR(500) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'active' COMMENT 'active | suspended | banned',
    trial_ends_at DATETIME NULL,
    current_plan_id BIGINT UNSIGNED NULL,
    subscription_expires_at DATETIME NULL,
    storage_used_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_shops_owner (owner_user_id),
    KEY idx_shops_status (status),
    KEY idx_shops_trial (trial_ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- users ----
CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id BIGINT UNSIGNED NULL COMMENT 'NULL for Super Admin',
    role_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    mobile VARCHAR(30) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'active' COMMENT 'active | banned | suspended',
    theme_preference VARCHAR(10) NOT NULL DEFAULT 'system' COMMENT 'system | light | dark (FR-PROFILE-02)',
    language VARCHAR(5) NOT NULL DEFAULT 'bn' COMMENT 'bn | en (D6)',
    photo_path VARCHAR(500) NULL,
    last_login_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_shop (shop_id),
    KEY idx_users_role (role_id),
    KEY idx_users_mobile (mobile),
    KEY idx_users_status (status),
    CONSTRAINT fk_users_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- shops FKs added now that users exists (cycle resolution, see header).
ALTER TABLE shops
    ADD CONSTRAINT fk_shops_owner FOREIGN KEY (owner_user_id) REFERENCES users (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    ADD CONSTRAINT fk_shops_plan FOREIGN KEY (current_plan_id) REFERENCES plans (id) ON DELETE RESTRICT ON UPDATE CASCADE;

-- --------------------------------------------------------- subscriptions ----
CREATE TABLE IF NOT EXISTS subscriptions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id BIGINT UNSIGNED NOT NULL,
    plan_id BIGINT UNSIGNED NOT NULL,
    duration VARCHAR(10) NOT NULL COMMENT '6mo | 1yr (exactly two durations, §10.1)',
    amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    starts_at DATETIME NOT NULL,
    expires_at DATETIME NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'active' COMMENT 'trial | active | expired | cancelled',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_subscriptions_shop (shop_id, status, expires_at),
    KEY idx_subscriptions_plan (plan_id),
    CONSTRAINT fk_subscriptions_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_subscriptions_plan FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------- payments ----
CREATE TABLE IF NOT EXISTS payments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id BIGINT UNSIGNED NOT NULL,
    subscription_id BIGINT UNSIGNED NULL,
    plan_id BIGINT UNSIGNED NULL,
    duration VARCHAR(10) NULL COMMENT '6mo | 1yr',
    amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    payment_method_id BIGINT UNSIGNED NULL,
    method_name VARCHAR(50) NULL COMMENT 'Snapshot of the method name at submit time',
    sender_number VARCHAR(30) NOT NULL COMMENT 'Number the shop paid FROM',
    transaction_id VARCHAR(100) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' COMMENT 'pending | confirmed | rejected',
    rejection_reason TEXT NULL,
    verified_by BIGINT UNSIGNED NULL COMMENT 'Admin user who verified it',
    verified_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_payments_shop (shop_id, status),
    KEY idx_payments_txn (transaction_id),
    KEY idx_payments_status (status, created_at),
    CONSTRAINT fk_payments_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_payments_subscription FOREIGN KEY (subscription_id) REFERENCES subscriptions (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_payments_plan FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_payments_method FOREIGN KEY (payment_method_id) REFERENCES payment_methods (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_payments_verified_by FOREIGN KEY (verified_by) REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------- feature_usage ----
CREATE TABLE IF NOT EXISTS feature_usage (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id BIGINT UNSIGNED NOT NULL,
    tool_key VARCHAR(50) NOT NULL,
    uses INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Completed outputs only (FR-TOOL-22)',
    last_used_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_feature_usage_shop_tool (shop_id, tool_key),
    CONSTRAINT fk_feature_usage_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------- templates ----
CREATE TABLE IF NOT EXISTS templates (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id BIGINT UNSIGNED NOT NULL,
    name_en VARCHAR(200) NOT NULL,
    name_bn VARCHAR(200) NOT NULL,
    layout_data JSON NULL COMMENT 'Template layout / fields definition',
    is_system TINYINT(1) NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_templates_category (category_id, is_active),
    CONSTRAINT fk_templates_category FOREIGN KEY (category_id) REFERENCES template_categories (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------- shop_templates ----
CREATE TABLE IF NOT EXISTS shop_templates (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NULL,
    name VARCHAR(200) NOT NULL,
    layout_data JSON NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_shop_templates_shop (shop_id, category_id),
    CONSTRAINT fk_shop_templates_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_shop_templates_category FOREIGN KEY (category_id) REFERENCES template_categories (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_shop_templates_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------- customers ----
CREATE TABLE IF NOT EXISTS customers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    mobile VARCHAR(30) NOT NULL,
    address VARCHAR(500) NULL,
    note TEXT NULL,
    last_visit_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_customers_shop (shop_id),
    KEY idx_customers_shop_mobile (shop_id, mobile),
    KEY idx_customers_shop_name (shop_id, name),
    CONSTRAINT fk_customers_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ work_outputs ----
CREATE TABLE IF NOT EXISTS work_outputs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id BIGINT UNSIGNED NOT NULL,
    customer_id BIGINT UNSIGNED NULL,
    job_id BIGINT UNSIGNED NULL,
    tool_key VARCHAR(50) NOT NULL,
    title VARCHAR(255) NULL,
    input_file_id BIGINT UNSIGNED NULL,
    output_file_id BIGINT UNSIGNED NULL,
    settings JSON NULL COMMENT 'Tool settings used to produce this output',
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_work_outputs_shop (shop_id),
    KEY idx_work_outputs_customer (customer_id),
    KEY idx_work_outputs_job (job_id),
    KEY idx_work_outputs_tool (shop_id, tool_key),
    CONSTRAINT fk_work_outputs_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_work_outputs_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_work_outputs_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------- services ----
CREATE TABLE IF NOT EXISTS services (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    unit VARCHAR(50) NOT NULL DEFAULT 'piece',
    default_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_services_shop (shop_id, is_active),
    CONSTRAINT fk_services_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------- jobs ----
CREATE TABLE IF NOT EXISTS jobs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id BIGINT UNSIGNED NOT NULL,
    customer_id BIGINT UNSIGNED NOT NULL,
    job_number VARCHAR(50) NOT NULL COMMENT 'Short shop-unique number (FR-JOB-03)',
    status VARCHAR(20) NOT NULL DEFAULT 'pending' COMMENT 'pending | in_progress | ready | delivered | cancelled',
    total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    amount_paid DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    amount_due DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    delivery_note TEXT NULL,
    delivered_at DATETIME NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_jobs_shop_number (shop_id, job_number),
    KEY idx_jobs_shop_status (shop_id, status, created_at),
    KEY idx_jobs_customer (customer_id),
    CONSTRAINT fk_jobs_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_jobs_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_jobs_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------- job_items ----
CREATE TABLE IF NOT EXISTS job_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    job_id BIGINT UNSIGNED NOT NULL,
    service_id BIGINT UNSIGNED NULL,
    service_name VARCHAR(150) NOT NULL COMMENT 'Snapshot — survives service rename/delete',
    quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    line_total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_job_items_job (job_id),
    CONSTRAINT fk_job_items_job FOREIGN KEY (job_id) REFERENCES jobs (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_job_items_service FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------ files ----
CREATE TABLE IF NOT EXISTS files (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id BIGINT UNSIGNED NOT NULL,
    customer_id BIGINT UNSIGNED NULL,
    job_id BIGINT UNSIGNED NULL,
    work_output_id BIGINT UNSIGNED NULL,
    stored_path VARCHAR(500) NOT NULL COMMENT 'Relative to storage/uploads/<shop_id>/ — never a public URL',
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NULL,
    size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
    type VARCHAR(50) NULL COMMENT 'photo | signature | document | pdf | output | other',
    tool_key VARCHAR(50) NULL COMMENT 'Tool that produced this file, if any (FR-FILE-01)',
    uploaded_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_files_shop (shop_id),
    KEY idx_files_customer (customer_id),
    KEY idx_files_job (job_id),
    CONSTRAINT fk_files_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_files_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_files_job FOREIGN KEY (job_id) REFERENCES jobs (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_files_work_output FOREIGN KEY (work_output_id) REFERENCES work_outputs (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_files_uploaded_by FOREIGN KEY (uploaded_by) REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- work_outputs file FKs (added now that files exists; avoids a second cycle).
ALTER TABLE work_outputs
    ADD CONSTRAINT fk_work_outputs_input_file FOREIGN KEY (input_file_id) REFERENCES files (id) ON DELETE SET NULL ON UPDATE CASCADE,
    ADD CONSTRAINT fk_work_outputs_output_file FOREIGN KEY (output_file_id) REFERENCES files (id) ON DELETE SET NULL ON UPDATE CASCADE,
    ADD CONSTRAINT fk_work_outputs_job FOREIGN KEY (job_id) REFERENCES jobs (id) ON DELETE SET NULL ON UPDATE CASCADE;

-- --------------------------------------------------------- remember_tokens ----
CREATE TABLE IF NOT EXISTS remember_tokens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL COMMENT 'SHA-256 of the raw token; raw token is never stored',
    user_agent VARCHAR(255) NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_remember_tokens_hash (token_hash),
    KEY idx_remember_tokens_user (user_id, expires_at),
    CONSTRAINT fk_remember_tokens_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------- notices ----
CREATE TABLE IF NOT EXISTS notices (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id BIGINT UNSIGNED NOT NULL,
    type VARCHAR(30) NOT NULL COMMENT 'info | payment | trial | ban | suspend | delete | announcement',
    title VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    reason TEXT NULL COMMENT 'Proper-notice reason (FR-ADMIN-02)',
    effective_date DATE NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notices_shop (shop_id, is_read, created_at),
    CONSTRAINT fk_notices_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ activity_logs ----
CREATE TABLE IF NOT EXISTS activity_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    actor_id BIGINT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL COMMENT 'e.g. auth.login, admin.shop_ban, payments.confirm',
    target_type VARCHAR(50) NULL,
    target_id BIGINT UNSIGNED NULL,
    detail TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_activity_logs_actor (actor_id, created_at),
    KEY idx_activity_logs_action (action, created_at),
    KEY idx_activity_logs_target (target_type, target_id),
    CONSTRAINT fk_activity_logs_actor FOREIGN KEY (actor_id) REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ announcements ----
-- ADDITION (see header): FR-ADMIN-07 — Admin notices on every shop dashboard.
CREATE TABLE IF NOT EXISTS announcements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    title_en VARCHAR(255) NOT NULL,
    title_bn VARCHAR(255) NOT NULL,
    body_en TEXT NULL,
    body_bn TEXT NULL,
    starts_at DATETIME NULL,
    ends_at DATETIME NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_announcements_active (is_active, starts_at, ends_at),
    CONSTRAINT fk_announcements_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- mail_logs ----
-- ADDITION (see header): FR-MAIL-03 — failed sends visible in Admin.
CREATE TABLE IF NOT EXISTS mail_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id BIGINT UNSIGNED NULL,
    recipient VARCHAR(255) NOT NULL,
    template_key VARCHAR(100) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'sent' COMMENT 'sent | error',
    error_message TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_mail_logs_status (status, created_at),
    KEY idx_mail_logs_shop (shop_id, created_at),
    CONSTRAINT fk_mail_logs_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------- password_resets ----
-- ADDITION (see header): FR-SHOP-02 — forgot-password tokens (hashed, 60 min).
CREATE TABLE IF NOT EXISTS password_resets (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(255) NOT NULL,
    token_hash CHAR(64) NOT NULL COMMENT 'SHA-256 of the raw token; raw token is emailed only',
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_password_resets_email (email),
    KEY idx_password_resets_hash (token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
-- End of schema. Import order: schema.sql THEN seed.sql (seed references
-- roles/permissions/plans/payment_methods/tools/template_categories/settings).
