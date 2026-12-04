# Meme Studio

A mobile-first, multi-shop subscription web app for photocopy, print and
photo studio shops in Bangladesh. Presented by OpenIntelix
(https://x.com/openIntelix).
GitHub: `nbappi773-max/meme-studio` · PRD v3.1 FINAL:
`your_files/studiozly-mvp-prd/studiozly-mvp-prd.docx` · Contract:
`ARCHITECTURE.md` (read it first — it is the source of truth for the
tree, palette, routing, RBAC and file ownership) · Acceptance checklist:
`docs/ACCEPTANCE.md` (PRD §19, with exact XAMPP steps per milestone).

**Stack:** pure PHP 8.1+ (no framework), MySQL (utf8mb4, InnoDB),
Tailwind via CDN (`darkMode: 'class'` — production should switch to
compiled Tailwind), vanilla JS, PHPMailer over SMTP, TCPDF server-side.
**Status: M1–M7 complete.** M7 is launch hardening: public landing page
with live pricing, responsive polish, security pass, backups, and the
§19 acceptance checklist. Nothing is pushed to GitHub from this build.

## What is built (M1–M7)

- **M1 — Foundation:** skeleton, config from `.env`, full §14 schema +
  seed, auth (register/login by email-or-mobile, remember-me with
  hashed tokens, forgot/reset, ban/suspend blocks login + kills
  tokens), DB-driven RBAC, shop isolation by `shop_id`, CSRF on every
  POST, `password_hash` only, TrialGuard + FeatureUsage (7-day trial,
  15 uses/feature), ToolsRegistry, MailService, Settings, Activity log,
  Notifier, layouts + Lucide/Font Awesome self-hosted, System/Light/
  Dark theme, Bangla/English switch, Profile/Settings.
- **M2 — Shop core:** dashboard, customers + customer workspace
  (saved work, search, history), services/price list, jobs + queue +
  receipts, files + storage limits, staff, shop settings.
- **M3 — Studio core tools:** passport sheet, ID card, A4 document,
  CV builder, ready-made documents, template library (10 categories +
  shop-saved custom templates), OCR with Word/PDF export.
- **M4 — Image, PDF & conversion suite:** government photo/signature
  (300×300 / 300×80, bulk + ZIP), image resize / KB compression /
  format conversion / image-to-PDF (all with bulk), the seven PDF
  tools, Bijoy–Unicode text + `.docx` converter.
- **M5 — Money:** ledger + reports, plans, trial lifecycle with the
  15-use cap and the lock, manual bKash/Nagad/Upay/Rocket payment
  with Admin verification and membership activation (6mo / 1yr).
- **M6 — Admin complete:** shop management (extend/ban/suspend/
  delete with 7-day notice), payment queue, plans, payment methods,
  tool publishing (incl. link tools), templates, settings, roles,
  announcements, activity log, platform reports.
- **M7 — Launch hardening:** public landing page with **live pricing**
  (signed-in users go straight to the dashboard, never the landing
  page), responsive polish at 360 px / tablet / desktop, security
  pass, `scripts/backup.sh` + `scripts/restore.sh` (7-day retention),
  `docs/ACCEPTANCE.md`, and the integration fixes listed in
  `docs/ACCEPTANCE.md` §8 / the M7 handover report (recursive
  autoloader, `{param}` router support, nav fixes, locked-screen fix,
  `Tool::update()` allow-list, PDF registry-route fix via migration
  008, duplicate Admin/Shop controller class names).

## XAMPP setup (Windows)

1. **Prerequisites:** XAMPP with PHP >= 8.1, MySQL, extensions
   `pdo_mysql`, `mbstring`, `gd`, `zip`, and Apache `mod_rewrite`
   (enabled by default in XAMPP). **No DocumentRoot change is
   needed:** copy/clone the project to e.g.
   `C:\xampp\htdocs\meme` and open `http://localhost/meme/` —
   the project-root `.htaccess` forwards every request into
   `public/` (the only web root) without showing `/public` in the
   URL. The same code also works at a domain root or in a
   production subfolder (set `SITE_URL` in `.env` accordingly).
   `app/`, `config/`, `database/`, `storage/` and `vendor/` are
   always blocked from direct web access. (If `mod_rewrite` is
   unavailable, point DocumentRoot at `public/` instead.)
2. **Database:** in phpMyAdmin (or the MySQL shell) create the
   database, then import **in this order**:
   ```sql
   CREATE DATABASE meme_studio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   ```bash
   mysql -u root -p meme_studio < database/schema.sql
   mysql -u root -p meme_studio < database/seed.sql
   ```
   Only two SQL files exist: `schema.sql` (tables) and `seed.sql`
   (everything else — roles, plans, settings, tools, templates, and
   the former migrations 005–008, merged in on 2026-12-04). The whole
   import is safe to re-run.
   Seed defaults: plans Starter ৳499/6mo, Pro ৳899/6mo, Business
   ৳1,099/6mo (1-year = 2× 6mo minus 15%); trial 7 days, 15 uses per
   feature; payment-method receiving numbers are **empty on purpose**
   — the Admin must fill them in (never seed a real number).
3. **Environment:** copy `.env.example` to `.env` and fill in
   `DB_DATABASE/DB_USERNAME/DB_PASSWORD`, `SITE_URL` — the exact URL
   you open the site at, e.g. `SITE_URL=http://localhost/meme` —
   and the SMTP values
   (`MAIL_HOST/MAIL_PORT/MAIL_USERNAME/MAIL_PASSWORD/MAIL_FROM_ADDRESS`).
   The SMTP password lives only here — never in code or the database.
   Set `APP_DEBUG=false` on staging/production.
4. **Libraries:** `composer install` (installs PHPMailer, TCPDF, FPDI,
   PhpWord). All four libraries (PHPMailer 6.9.3, TCPDF 6.8.2, FPDI
   2.6.4, PhpWord 1.4.0) are already vendored under `vendor/` in this
   build, but `vendor/` is git-ignored, so a fresh clone has none of
   them until `composer install` (or a manual `vendor/` copy). The
   mail/PDF services fall back gracefully (log, don't crash) when a
   library is absent. Lucide 0.469.0 + Font Awesome Free 6.7.2 are self-hosted
   under `public/assets/vendor/`. If the deploy target has no
   Composer, copy `vendor/` manually instead — see Troubleshooting.
5. **Check:** `php scripts/install.php` — verifies PHP, extensions,
   `.env`, DB connection and seed row counts. Fix any `[FAIL]` line.
6. **Admin:** create the Super Admin (no default password exists
   anywhere):
   ```bash
   php scripts/create_admin.php "Admin Name" admin@example.com 01XXXXXXXXX
   # you will be prompted for the password (min 8 characters)
   ```
7. **Run:** start Apache + MySQL in XAMPP and open `SITE_URL`
   (e.g. `http://localhost/meme/` — no `/public` in the URL).
   Signed-out visitors see
   the **landing page** with live pricing; signed-in users go
   straight to their dashboard (shop → `shop/dashboard`, Super
   Admin → `admin/dashboard`).

## Project structure (final)

```
config/config.php        .env loader (returns config array, no secrets)
public/index.php         front controller (session, remember-me, routing;
                         recursive autoloader incl. Shop/Tools/Admin, M7)
public/.htaccess         pretty URLs -> ?route=..., deny .env
.htaccess                root defence-in-depth (deny app/config/database/
                         storage/vendor when the root is ever served)
public/assets/css/app.css  palette vars (Dark/Light), print = white,
                         M7 responsive additions at the end
public/assets/js/theme.js  no-flash theme, System live via matchMedia
public/assets/js/app.js    Lucide init, CSRF helper, M7 landing menu +
                         pricing-duration toggle
public/assets/vendor/    lucide (0.469.0) + font-awesome free (6.7.2)
app/Core/                Router (M7: {param} support), Database, Auth,
                         RBAC, Helpers, View, Settings, TrialGuard,
                         FeatureUsage
app/Services/            MailService, SettingsService, ToolsRegistry,
                         Activity, Notifier, PdfService, + per-area
                         services (M2–M6)
app/Models/              User, Shop, Plan, Tool, Setting, + per-area
                         models (M2–M6)
app/Controllers/         AuthController, ProfileController,
                         LandingController (M7)
app/Controllers/Shop/    Dashboard, Customer, Job, Service, File,
                         Billing, Payment, Ledger, Staff, ShopSettings
app/Controllers/Shop/Tools/  Passport, IdCard, A4Doc, Cv, Docs, Ocr,
                         Template, GovPhoto, ImageSuite, PdfTools, Bijoy
app/Controllers/Admin/   Dashboard, Shop, Plan, Payment, PaymentMethod,
                         Tool, TemplateAdmin, Setting, Role, Announcement,
                         ActivityLog, Report (M7: the two Admin classes
                         that collided with Shop names are renamed
                         AdminDashboardController /
                         AdminPaymentController — file names unchanged)
app/Views/layouts/       shop.php, admin.php, public.php, landing.php (M7)
app/Views/landing/       index.php, pricing.php, _pricing.php,
                         _features.php, _footer.php (M7)
app/Views/auth/          register, login, forgot, reset, locked (M7 copy)
app/Views/profile/       settings (theme picker)
app/Views/shop/          dashboard, customers, jobs, files, ledger,
                         services, staff, billing, tools, settings
app/Views/admin/         dashboard, shops, plans, payments, payment
                         methods, tools, templates, settings, roles,
                         announcements, activity log, reports
app/routes/              core.php, shop_core.php (M7: 3 {id} proof
                         routes), tools_core.php, tools_media.php,
                         billing.php, admin.php, landing.php (M7)
lang/en.php, lang/bn.php 1072 keys each, identical key sets (M7)
database/schema.sql      full §14 schema (+ announcements, mail_logs,
                         password_resets — documented in the file header)
database/seed.sql        roles/permissions, plans, payment methods,
                         settings, 20 tools (M7: PDF tools point at
                         shop/tools/pdf), 10 template categories,
                         17 system templates, duplicate-payment flag,
                         deletion-notice columns, link-open mode,
                         per-shop recent sizes, PDF route fix
                         (former seeds/templates.sql + migrations
                         005–008 merged in, 2026-12-04 — only two
                         SQL files exist now: schema.sql + seed.sql)
scripts/create_admin.php CLI Super Admin creation (argv/prompt password)
scripts/install.php      CLI install checker
scripts/backup.sh        DB dump + uploads tar, 7-day retention (M7)
scripts/restore.sh       restore one backup dir, confirms first (M7)
storage/uploads/         private files (git-ignored, served via the
                         download controller only; .htaccess denies
                         direct web access)
docs/ACCEPTANCE.md       PRD §19 checklist with XAMPP steps (M7)
vendor/                  git-ignored; composer install is canonical
backups/                 created by backup.sh; git-ignored, never commit
```

## Backup & restore (PRD §17)

- **Back up** (daily, e.g. Task Scheduler / cron `0 2 * * *`):
  `bash scripts/backup.sh` → `backups/<YYYY-MM-DD_HHMMSS>/` with
  `database.sql.gz` (mysqldump `--single-transaction`), `uploads.tar.gz`
  (`storage/uploads/`) and `MANIFEST.txt`. Backups older than 7 days
  are pruned (`RETENTION_DAYS=7` default; `BACKUP_DIR` overrides the
  location). **Keep an off-server copy** — a backup on the same disk
  does not survive a disk failure.
- **Restore** (staging first, never blind on production):
  `bash scripts/restore.sh backups/<stamp>` — it asks you to type
  `RESTORE`, then overwrites the DB named in `.env` and replaces
  `storage/uploads/`. Always back up first, then verify with
  `docs/ACCEPTANCE.md` §8 step 8 (log in as a test shop, check
  customers/jobs/files and Admin totals). The §19 gate requires one
  restore performed + verified on staging before launch.
- `backups/` is git-ignored: database dumps contain real shop and
  customer data and must never be committed or pushed.

## How to run / use

- **Visitor:** open `SITE_URL` → landing page → "Start free trial"
  → register → dashboard with a 7-day trial. `/pricing` shows the
  same live plans; `/signup-cta` is the trial entry point.
- **Shop:** dashboard → customers → jobs → tools (passport, ID,
  CV, docs, gov photo, Bijoy, PDF, image, OCR, templates) → files →
  ledger/reports → billing (choose plan, pay by bKash/Nagad/Upay/
  Rocket, submit sender number + transaction ID) → shop settings.
- **Super Admin:** `admin/dashboard` → shops, payments queue, plans,
  payment methods, tools, templates, settings, roles, announcements,
  activity log, reports.
- **URLs:** `/?route=shop/dashboard` and pretty `/shop/dashboard`
  both work (`.htaccess` rewrite). Record ids also work as
  `/shop/customers/view/3`, `/shop/jobs/view/12`, `/shop/receipt/12`
  (M7 `{param}` proof routes) alongside the `?id=` forms.

## Rules every milestone follows

- Real code, no TODO/placeholder stubs; every import in
  `composer.json`; `.env.example` lists every env var; prepared
  statements everywhere; no `eval()`; all shop-panel strings via
  `t()` in both languages (1072 keys, identical sets); commercial
  values in settings/DB, never hard-coded.
- PHP cannot be executed in the build VM — code is validated by
  brace/tag balance checks + `node --check` on JS + SQL structure
  checks. Never claim PHP was run here; acceptance runs on
  XAMPP/staging per `docs/ACCEPTANCE.md`.

## Troubleshooting

- **`vendor/` missing after clone/pull:** it is git-ignored by
  design. Run `composer install` from the project root. On a host
  without Composer, copy a `vendor/` directory from a machine that
  has one (same PHP version) — never commit `.env` while doing it.
  PHPMailer/TCPDF missing → mail/PDF features log the failure and
  keep working (welcome mail is still created as an in-app notice;
  SMTP failure **never blocks signup**).
- **"Database connection failed":** check `.env` (`DB_HOST`,
  `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`), that MySQL is
  running, and that `schema.sql` + `seed.sql` were imported in order.
  Run `php scripts/install.php` for the exact failing check.
- **403 Forbidden on `http://localhost/meme/` or CSS missing:**
  the root `.htaccess` rewrite (M8) was not in place, or
  `mod_rewrite` is off — then `http://localhost/meme/` serves the
  project root (no index file → 403) and `asset()` URLs point at
  the wrong base. Check `.htaccess` is present at the project root
  and `SITE_URL` in `.env` matches the URL you open
  (`SITE_URL=http://localhost/meme`). Direct
  `http://localhost/meme/public/` works even without the rewrite,
  but assets then 404 when `SITE_URL` is wrong.
- **PDF compress / PDF-to-image says a tool is missing:**
  Ghostscript / Poppler are optional. Install them for the full
  server-side path; without them the tools use their honest
  fallbacks (FPDI re-save for compress, browser PDF.js for
  to-image) and say so in the UI.
- **Prices on the landing page look stale:** they are read live
  from the `plans` table on every request — check the plan is
  `is_active = 1` in Admin → Plans, and that you are not looking at
  a cached page (hard-refresh). There are no hard-coded prices in
  the landing views.
- **Theme flashes the wrong colour on load:** `theme.js` must load
  in `<head>` before paint (all layouts do this). A cached old
  `app.css`/`theme.js` after deploy → hard-refresh.
- **Locked shop cannot reach billing:** billing routes are
  `allow_locked` by design — a locked shop must be able to pay.
  If the shop sees the locked screen instead, check the route is
  `shop/billing` (not a bookmarked `shop/pay` from an old build).
- **"Cannot declare class" after an update:** fixed in M7 by
  renaming the two colliding Admin classes
  (`AdminDashboardController`, `AdminPaymentController`). If you
  see it for another name, two controllers share a class name —
  rename the newer one, update its route file, and re-check with
  the duplicate-class scan in the M7 report.
