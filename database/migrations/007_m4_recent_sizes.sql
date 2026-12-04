-- ============================================================================
-- Meme Studio — migration 007 (M4). Shop-remembered resize sizes.
-- FR-TOOL-17: "the shop's own used sizes Should be remembered."
-- The global `settings` table has no shop_id, so per-shop sizes cannot
-- live there without leaking across shops. This small table stores them
-- per shop instead. Import after schema.sql + seed.sql:
--   mysql -u root -p meme_studio < database/migrations/007_m4_recent_sizes.sql
-- Safe to re-run (IF NOT EXISTS).
-- ============================================================================

CREATE TABLE IF NOT EXISTS shop_recent_sizes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id BIGINT UNSIGNED NOT NULL,
    tool_key VARCHAR(50) NOT NULL DEFAULT 'img_resize',
    width INT UNSIGNED NOT NULL,
    height INT UNSIGNED NOT NULL,
    uses INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_recent_sizes_shop_tool_size (shop_id, tool_key, width, height),
    KEY idx_recent_sizes_shop (shop_id, uses),
    CONSTRAINT fk_recent_sizes_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
