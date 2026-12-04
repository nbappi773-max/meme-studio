-- ============================================================================
-- Meme Studio — migration 008 (M7, launch hardening).
-- Fixes the seven PDF-tool registry routes for installs that already ran
-- seed.sql with the old values (M7 found by the tools-registry cross-check:
-- the seed pointed pdf_merge / pdf_split / pdf_reorder / pdf_compress /
-- pdf_to_image / pdf_to_text / pdf_pagenum at shop/tools/pdf-* routes that
-- never existed, so the Shop tools-home links for those seven tools 404'd.
-- The seven tools share ONE tabbed page, shop/tools/pdf — M4
-- PdfToolsController::show() + shop/tools/pdf_tools.php).
-- seed.sql carries the same fix for fresh installs; this migration repairs
-- already-seeded databases. Safe to re-run (plain UPDATE, no DDL).
--
-- Import after schema.sql + seed.sql + migrations 005/006/007:
--   mysql -u root -p meme_studio < database/migrations/008_pdf_tool_routes.sql
-- ============================================================================

SET NAMES utf8mb4;

UPDATE tools SET route = 'shop/tools/pdf'
WHERE `key` IN ('pdf_merge', 'pdf_split', 'pdf_reorder', 'pdf_compress',
                'pdf_to_image', 'pdf_to_text', 'pdf_pagenum')
  AND route <> 'shop/tools/pdf';
