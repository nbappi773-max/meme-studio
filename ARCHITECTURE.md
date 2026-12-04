# Meme Studio — Shared Architecture Contract (ALL milestones must follow this)

Source of truth: PRD v3.1 FINAL at `~/workspace/your_files/studiozly-mvp-prd/studiozly-mvp-prd.docx`
(full text extract: `/tmp/prd.txt` — 582 lines; if it is gone, re-extract with python-docx).
Build root: `~/workspace/meme-studio-build/` — this file lives at its top. Do NOT push to GitHub.
Environment: PHP is NOT installed in this VM and CANNOT be run here. Write real, careful
PHP 8.1+ code; validate with brace/tag balance scripts and `node --check` on JS; NEVER claim
PHP was executed. Every milestone report must include exact XAMPP test steps.

## 1. Palette (sampled from the screenshot — it is a gradient, no flat hex is printed in it)
Sampled values (PIL, 2026-12-04): darkest pixel #1D0905, modal dark #302010, bluest #244BB5,
modal blue #2040A0, orangest #F28B45, modal orange #D07040.
Canonical tokens — use EXACTLY these everywhere, never invent other brand hexes:
- Midnight Black (Dark 60% main): `#16110E` — page/panel/sidebar/header backgrounds in Dark
- Electric Blue (30% second): `#244BB5` — cards/secondary surfaces, links, active states
- Sunset Orange (10% accent): `#F28B45` — primary CTA buttons, key highlights, badges ONLY
- Off White (Light 60% main): `#F7F3EC` — replaces Midnight Black in Light; Blue/Orange unchanged
- Text on dark: `#F5F1EA`; text on light: `#1B1713`; muted text: `#8A8378` (both themes, AA contrast)
- Print / PDF / receipts / exports: ALWAYS white background `#FFFFFF`, dark text — never themed.
CSS variables on `:root` / `[data-theme="dark"]` / `[data-theme="light"]` in
`public/assets/css/app.css`. Tailwind class-based dark mode (`darkMode: 'class'`).

## 2. Stack and layout
Pure PHP 8.1+, no framework. MySQL (utf8mb4, InnoDB). Tailwind via CDN script with
`darkMode:'class'` config (document in README that production should switch to compiled
Tailwind; CDN is the MVP XAMPP path). Vanilla JS + libraries per PRD §12 via CDN with
graceful degradation (Cropper.js, jsPDF + html2canvas, Tesseract.js, JSZip).
Composer only for libraries (PHPMailer, TCPDF, FPDI, PhpWord). PHPMailer + TCPDF are
vendored under `vendor/` when downloadable (no dependencies); the rest via composer.json
with graceful fallback (log, do not crash) when absent.
Mail: ONE service, `app/Services/MailService.php`, PHPMailer over SMTP from env.
Secrets: ONLY in `.env` (never committed). Ship `.env.example` with placeholders only.
No default admin password anywhere in code or seed: the installer creates the admin
from installer input, or documents the `php scripts/create_admin.php` CLI step.

## 3. Final tree (M1 creates the skeleton; later milestones fill ONLY their own areas)
```
meme-studio-build/
  ARCHITECTURE.md  README.md  .env.example  .gitignore  composer.json
  config/config.php            (loads .env, returns array; NO secrets in code)
  public/                      (WEB ROOT — root .htaccess forwards into it,
                                so http://localhost/meme/ works with no
                                DocumentRoot change; see README §XAMPP setup)
    index.php                  (front controller — M1 ONLY)
    .htaccess                  (pretty URLs -> index.php, deny direct app/ access)
    assets/css/app.css  assets/js/app.js  assets/js/theme.js
    assets/js/tools/           (per-tool JS — M3/M4 own their files)
    assets/vendor/             (lucide + font-awesome self-hosted — M1)
    uploads/                   (NOT in repo; .gitignore; private storage outside web root
                                is preferred: storage/uploads/ — see §6)
  app/
    Core/                      (M1 ONLY: Router.php, Database.php, Auth.php, RBAC.php,
                                Helpers.php (t(), csrf, esc, redirect, icon()), View.php,
                                Settings.php, TrialGuard.php, FeatureUsage.php)
    Services/                  (MailService, SettingsService, ToolsRegistry — M1;
                                per-area services in later milestones)
    Models/                    (thin PDO models, one per table, M1 core + later areas)
    Controllers/
      AuthController.php  ProfileController.php  LandingController.php (M7)
      Shop/  (Dashboard, Customer, Job, Service, File, Billing, Payment, Ledger — M2/M5)
      Shop/Tools/  (Passport, IdCard, A4Doc, Cv, Docs, Ocr, Template — M3;
                    GovPhoto, ImageSuite, PdfTools, Bijoy — M4)
      Admin/  (Dashboard, Shop, Plan, Payment, Tool, Template, Setting, Announcement,
               ActivityLog, Report — M6)
    Views/
      layouts/shop.php  layouts/admin.php  layouts/public.php  (M1 ONLY)
      auth/  profile/  (M1)   shop/ (M2/M3/M4/M5)   admin/ (M6)   landing/ (M7)
    routes/  core.php (M1)  shop_core.php (M2)  tools_core.php (M3)  tools_media.php (M4)
             billing.php (M5)  admin.php (M6)  landing.php (M7)
  database/
    schema.sql                 (M1 ONLY — FULL §14 schema, see §5)
    seed.sql                   (roles/permissions, plans, payment methods,
                                settings, tools registry, 10 template categories,
                                17 system templates, duplicate-payment flag,
                                deletion-notice columns, link-open mode,
                                per-shop recent sizes, PDF route fix —
                                old seeds/templates.sql + migrations 005–008
                                merged in 2026-12-04; only schema.sql +
                                seed.sql exist now)
  lang/en.php  lang/bn.php     (M1 skeleton + core keys; each milestone ADDS its own keys
                                to BOTH files, same key set, never a key in one language only)
  storage/uploads/             (private files; .gitignore; served via download controller)
  scripts/                     (create_admin.php, backup.sh — M1/M7)
  docs/ACCEPTANCE.md           (M7 — §19 checklist with XAMPP steps)
```

## 4. Routing, auth, RBAC — the contract every controller follows
- URL form (M8): pretty URLs built by `url()` from the single `SITE_URL`
  value — `SITE_URL/shop/dashboard`, `SITE_URL/shop/tools/passport`,
  `SITE_URL/admin/payments`. The root `.htaccess` forwards the project-root
  URL into `public/`; `public/.htaccess` rewrites the path to
  `?route=shop/dashboard` for the Router. `/?route=...` still works
  identically (direct query string), and `url()` never hard-codes a
  host or subfolder. `APP_ROOT` is the filesystem root (all file
  operations); `SITE_URL` is only for browser-facing URLs.
- `public/index.php` (M1): loads config, starts session (secure flags, regenerate on login),
  loads `app/routes/*.php` route tables, dispatches `Controller@method`, enforces:
  guest routes (landing/login/register/forgot) vs auth routes; every auth route checks
  `Auth::user()`, shop status (banned/suspended blocks login + kills remember tokens),
  trial/subscription lock (locked shops: read-only views allowed, create/edit/upload/
  tool-use/download blocked with the paywall screen), and `RBAC::can($permission)`.
- RBAC: DB-driven. Roles: super_admin, shop_owner, staff. Permissions as keys, e.g.
  `customers.view`, `customers.manage`, `jobs.create`, `jobs.delete`, `tools.use`,
  `shop.settings`, `shop.billing`, `staff.manage`, `reports.view`, `admin.*`.
  Staff defaults per PRD §6.2; Owner has all shop permissions; Super Admin has `admin.*`.
  Server-side check on EVERY action, not just menu hiding (FR-RBAC-01).
- Shop isolation: EVERY shop-owned query has `WHERE shop_id = :shop_id` from the session
  user. Never trust an id from the URL without re-checking its shop_id (FR §6).
- CSRF: `csrf_token()` in every POST form, `verify_csrf()` on every POST handler.
- Passwords: `password_hash()` / `password_verify()` only. Remember-me: random token,
  ONLY its hash in `remember_tokens`, 30-day default from settings, revoked on logout /
  password change / ban / suspend (FR-SHOP-02).
- Files: uploads validated by MIME + extension + size, stored under
  `storage/uploads/<shop_id>/...` with random names, served only through a download
  controller that checks shop ownership (FR-FILE-03). Never a public direct link.
- SQL: prepared statements everywhere, no string-built queries. No `eval()`.
- i18n: ALL shop-panel user-visible strings via `t('key')` from `lang/bn.php` + `lang/en.php`;
  language preference per user (`users.language`, default `bn`), switcher in shop header
  + profile. Admin panel English-first but still via `t()` where the string also appears
  in the shop panel. Dates/numbers/currency in taka (৳).
- Icons: `icon('lucide', 'name')` / `icon('fa', 'fa-...')` helper rendering self-hosted
  Lucide + Font Awesome Free. Lucide primary, FA for brand/solid extras. Same icon for
  the same action everywhere. NO emoji as functional icons.
- Theme: `theme.js` in `<head>` before paint reads `localStorage` (mirrored from
  `users.theme_preference`) + `prefers-color-scheme` for System; sets
  `data-theme` + `dark` class; live `matchMedia` listener for System. Profile/Settings
  offers System/Light/Dark, applies instantly without reload, saves via AJAX to
  `users.theme_preference` + localStorage (FR-PROFILE-01–04).

## 5. Database (M1 writes the FULL schema; later milestones must NOT rewrite it)
Tables (PRD §14, exact names): users, roles, permissions, role_permissions, shops,
plans, subscriptions, payments, payment_methods, tools, feature_usage,
template_categories, templates, shop_templates, customers, work_outputs, services,
jobs, job_items, files, remember_tokens, notices, settings, activity_logs.
PLUS (PRD requires them but §14 omits the table): announcements, mail_logs (FR-MAIL-03),
password_resets. M1 documents these three additions in schema.sql header.
Rules: `id` BIGINT UNSIGNED AUTO_INCREMENT PK; `shop_id` on every shop-owned table with
FK + index; `created_at`/`updated_at` TIMESTAMP; soft-delete NOT used except shops
(status flag instead); utf8mb4_unicode_ci; all FKs `ON DELETE CASCADE` only where the
PRD says deleting a parent deletes children (customer -> work/files), otherwise RESTRICT.
Plans seed (starting defaults only, Admin-changeable): Starter ৳499/6mo, Pro ৳899/6mo,
Business ৳1,099/6mo; 1-year price = 2×6mo minus 15% (computed in seed, stored as value).
Plan limits finalised at M5 (D15): M1 seeds Starter (staff 1, storage 1 GB, jobs 200/mo,
customers 500), Pro (staff 3, storage 2 GB, jobs 500/mo, customers 1500), Business
(staff 5, storage 3 GB, jobs unlimited, customers unlimited) — M5 reviews and may change
via seed.sql Part C (ex-migration 005). Payment methods seed: bKash, Nagad, Upay, Rocket, enabled, receiving
number EMPTY (Admin must fill it; never seed a real number).
Tools registry seed: one row per tool key in §7 below, with bn/en names, icon library+name,
route, type built-in, order, published=1, plans JSON (all three), trial_available=1.
Trial: `settings.trial_days`=7, `settings.trial_uses_per_feature`=15 (FR-TOOL-22/§10.3:
one completed output = one use; previews do not count; one bulk ZIP = one use).
Feature counting helper: `FeatureUsage::record($shopId, $toolKey)` — called ONLY at the
moment an output is produced/downloaded, and `FeatureUsage::remaining()` shown on
dashboard + each tool screen. Lock: when trial expired or subscription expired,
`TrialGuard` blocks create/edit/upload/tool-use/download, read-only views stay.

## 6. Shared services (M1 builds; later milestones USE, do not duplicate)
- `Settings::get($key, $default)` / `set()` — DB-backed, cached per request; every
  commercial number (prices, limits, trial days, KB targets, PDF/bulk maxima,
  SMTP host/port, support WhatsApp/email, maintenance mode) comes from settings,
  NEVER hard-coded (PRD §11).
- `ToolsRegistry::publishedForPlan($planId, $isTrial)` — shop tools home renders from
  this only; a tool outside the plan shows LOCKED with upgrade message, never vanishes
  silently (FR-TOOL-24).
- `MailService::send($to, $templateKey, $vars)` — PHPMailer/SMTP from settings + env
  password; on failure logs to `mail_logs` and still creates the in-app notice
  (FR-MAIL-02/03). Graceful no-op (log only) if PHPMailer is absent.
- `Activity::log($actorId, $action, $targetType, $targetId, $detail)` — every login,
  plan/price change, payment confirm/reject, tool publish, ban/suspend/delete.
- `Notifier::notice($shopId, $type, $title, $body, $reason)` — in-app notices incl.
  ban/suspend/delete notices with reason + effective date (FR-ADMIN-02, D14: 7 days).

## 7. Tool keys (registry `tools.key` — use EXACTLY these)
passport, idcard, a4doc, cv, docs, govphoto, bijoy, pdf_merge, pdf_split, pdf_reorder,
pdf_compress, pdf_to_image, pdf_to_text, pdf_pagenum, img_resize, img_compress,
img_convert, img_to_pdf, ocr, templates.
Each tool page: customer picker (save-to-customer, FR-CUST-04), live preview, export,
trial-uses-remaining display, locked state when plan/trial forbids it, and on completed
output: save a `work_outputs` row + `files` row + `FeatureUsage::record()`.

## 8. File ownership (hard rule — do NOT edit another milestone's files)
- M1 owns: config/, app/Core/, app/Services/{Mail,Settings,ToolsRegistry,Activity,Notifier,
  FeatureUsage,TrialGuard}Service, database/schema.sql + seed.sql, public/index.php +
  .htaccess, layouts, auth/profile controllers+views, lang skeleton, assets/css/js core,
  vendor attempt, composer.json, .env.example, .gitignore, README skeleton.
- Later milestones own ONLY their listed directories + their own routes file + their own
  migration (only if the schema truly lacks something) + their own lang keys.
- If a core gap blocks you: implement the smallest workaround inside YOUR OWN service,
  do NOT edit Core, and report it as CORE-GAP in your milestone report.

## 9. Skills each milestone agent must read BEFORE coding
`~/workspace/custom-skills/spec_to_repo/SKILL.md`,
`~/workspace/custom-skills/senior_fullstack/SKILL.md`,
`~/workspace/custom-skills/senior_backend/SKILL.md`,
`~/workspace/custom-skills/senior_frontend/SKILL.md`,
`~/workspace/custom-skills/database_designer/SKILL.md`,
`~/workspace/custom-skills/i18n_localization/SKILL.md`,
`~/workspace/custom-skills/spec_driven_workflow/SKILL.md`.
Their rules: real code, no TODO/placeholder stubs; every import in the manifest;
.env.example lists every env var; README setup that actually works; spec-first with
FR IDs traced to code; i18n via t() with both locales in sync.

## 10. Verification (every milestone)
- `node --check` on every JS file you write; a Python brace/tag balance check on every
  PHP file (no PHP interpreter here); validate SQL by parsing with Python (balanced
  parens/semicolons, one statement at a time where it matters).
- Report: file tree + line counts, FR IDs delivered, exact XAMPP test steps for your
  milestone (import schema/seed, .env values, click path, expected result), what you
  could NOT verify (PHP not runnable), and any PRD ambiguity + the choice you made.
- Never claim PHP was run. Never commit secrets. Never push to GitHub.
