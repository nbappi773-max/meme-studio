# Meme Studio — Acceptance Checklist (PRD v3.1 FINAL §19)

> **Status: CHECKLIST, not a test report.** Every step below was derived
> from the shipped code (routes in `app/routes/*.php`, controllers,
> views, `database/*.sql`) so the click path and the expected result match
> what is actually built. **Nothing in this file was run in the build VM:
> PHP is not installed there and no browser is available** — each step
> must be executed on XAMPP (Windows) or staging and ticked off there.
> Record the result per step (Pass / Fail + date + tester + build) in the
> run log at the bottom. A step that fails blocks launch until fixed.

## 0. Test setup (do this once)

- **Devices:** one Android phone (Chrome, 360 px wide) + one desktop
  browser (Chrome). Every §19 paragraph is checked on **both**.
- **Hosts:** XAMPP (PHP ≥ 8.1, mod_rewrite on) with the project at
  `…\meme` and `SITE_URL=http://localhost/meme` for the fresh-install
  run — no DocumentRoot change (root `.htaccess` forwards into
  `public/`); staging subdomain for the §19 run.
- **Test accounts:**
  - Super Admin (created by `scripts/create_admin.php`, no default password).
  - Shop A (owner) + one Staff account in Shop A.
  - Shop B (owner) — for the isolation checks. Use different mobiles.
- **Test data:** a customer "Rahim Uddin 01711-000001" in Shop A; a
  customer with the same name in Shop B (different mobile).
- **Mail:** real SMTP in `.env` (FR-MAIL-01) — welcome / reset /
  payment / suspension mails are checked in a real inbox, not in logs.
- **Language:** run the shop-panel steps once in Bangla (default) and
  spot-check the same screens in English (switcher in the header).

## 1. Fresh install (run order — every milestone depends on this)

1. Install XAMPP with PHP ≥ 8.1 and extensions `pdo_mysql`,
   `mbstring`, `gd`, `zip`. Confirm in XAMPP shell:
   `php -v` (≥ 8.1) and `php -m` lists the four extensions.
   Optional but checked at setup: Ghostscript (`gs --version`) and
   Poppler (`pdftoppm -v`) — PDF compress / PDF-to-image fall back
   honestly when absent (FR-TOOL-16); note which are present.
2. Copy the project to e.g. `C:\xampp\htdocs\meme` and set
   `SITE_URL=http://localhost/meme` in `.env`. Open
   `http://localhost/meme/` — the landing page must load WITH its
   design (Tailwind + app.css + icons), with no `/public` in the
   URL. Confirm `http://localhost/meme/app/Core/Router.php` is **not**
   reachable (404/403) — only `public/` is the web root, and the
   root `.htaccess` forwards into it (§17, M8).
3. Create the database and import **in this exact order**:
   ```sql
   CREATE DATABASE meme_studio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   -- mysql -u root -p meme_studio < database/schema.sql
   -- mysql -u root -p meme_studio < database/seed.sql
   ```
   Only two SQL files exist (`schema.sql` + `seed.sql` — the old
   seeds/templates.sql and migrations 005–008 were merged into
   seed.sql on 2026-12-04).
   Re-running the whole import on an existing DB must not duplicate
   seed rows and must not fail (seed uses `ON DUPLICATE KEY UPDATE`
   and every DDL change is guarded / `IF NOT EXISTS`).
4. Copy `.env.example` to `.env` and fill `DB_*`, `SITE_URL`
   (`http://localhost/meme`), `MAIL_*` (SMTP password only here).
   `APP_DEBUG=false`.
5. `composer install` from the project root. If the deploy target has
   no Composer, copy `vendor/` manually instead — **never commit
   `.env`** (`vendor/` is git-ignored; PHPMailer + TCPDF are vendored,
   FPDI/PhpWord are composer-only and the services log + fall back
   when absent).
6. `php scripts/install.php` — every line must read `[ OK ]`.
   Fix any `[FAIL]` (missing extension / `.env` / DB / seed counts)
   before continuing.
7. Create the Super Admin:
   `php scripts/create_admin.php "Admin Name" admin@example.com 01XXXXXXXXX`
   (prompted for the password, min 8 chars). No default password
   exists anywhere — the release rule (§18) forbids shipping one.
8. Start Apache + MySQL, open `SITE_URL` (`http://localhost/meme/`).
   A signed-out visitor sees
   the **landing page** (M7); a signed-in user goes straight to the
   dashboard (FR-SHOP-02/D10).

## 2. M1 — Foundation (FR-SHOP-02, RBAC, trial guard, theme, i18n)

1. **Register:** open `/` → "Start free trial" → register a shop
   (owner name, shop name, email, mobile, password ≥ 8). Expected:
   instant activation, redirect to the **shop dashboard**, a welcome
   email arrives, and the dashboard shows the trial with **7 days
   remaining** (settings `trial_days`, default 7).
2. **Login:** log out → log in with **mobile number** + password.
   Expected: dashboard, no landing page in between. Log in with the
   email instead — same result.
3. **Saved login:** log in with "remember me" ticked → close the
   browser → reopen `SITE_URL`. Expected: straight to the dashboard,
   no login. Log out → reopen. Expected: login page. Change the
   password (Profile) → the saved login on the other browser ends.
4. **Forgot/reset:** "Forgot password" → submit email → open the
   reset link from the inbox → set a new password → log in with it.
5. **RBAC:** in Shop A, create a Staff account (Owner only:
   `shop/staff`). Log in as Staff. Expected: Staff can create jobs
   and use tools; opening `shop/settings`, `shop/billing` or
   `shop/staff` returns **403**. In Admin → Roles, switch a Staff
   permission off → Staff loses exactly that action (server-side,
   not just a hidden menu).
6. **Theme (FR-PROFILE-01–04):** Profile → switch System → Light →
   Dark. Expected: applies **instantly, no reload**; survives logout
   + login and a browser restart; follows the user to a second
   browser after login. Set System, then change the **device**
   light/dark setting — the app switches live. No flash of the wrong
   theme on load (theme.js runs in `<head>` before paint).
7. **Language:** header switcher Bangla ↔ English. Expected: shop
   panel strings change; the choice survives relogin (per-user
   `users.language`, default `bn`).
8. **Locked state (pre-check for M5):** none to force here — the
   lock is exercised in §6.

## 3. M2 — Shop core & customer workspace (FR-CUST, FR-JOB, FR-FILE)

1. **Dashboard (FR-SHOP-03):** create jobs (step 3) → dashboard
   shows today's jobs, pending, ready, today's income and total due
   matching the jobs just created. Trial-uses-remaining per feature
   is shown (15 at start). Storage bar shows usage vs plan limit.
2. **Customers:** add "Rahim Uddin 01711-000001" → add the same
   mobile again. Expected: duplicate warning, option to confirm.
   Edit the customer; delete requires `customers.delete`.
3. **Jobs:** create a job for Rahim with 2 service items from the
   price list (`shop/services` — add a service first, e.g. "Passport
   photo ৳100"). Expected: totals compute; changing status
   pending → in_progress → ready → delivered works; deleting a job
   needs `jobs.delete`. Receipt (`shop/receipt?id=…`, also
   `/shop/receipt/12` pretty form) prints white-on-white (D9).
4. **Customer workspace:** open Rahim's page
   (`shop/customers/view?id=…`, also `/shop/customers/view/3`).
   Expected: details, job history, saved work, files and dues on
   one page. Search a **partial** name ("Rah") or mobile ("01711")
   finds him with his last job. Start a new job from his page and
   reuse a saved photo **without re-uploading**.
5. **Files:** upload a JPG + a PDF to Rahim. Expected: stored under
   `storage/uploads/<shop_id>/…` with a random name; download goes
   through `shop/files/download` (shop-ownership checked) — there is
   **no public direct link**. Upload a `.exe` / oversized file.
   Expected: rejected with a Bangla error. Storage-full behaviour:
   exceed the plan limit → only the exceeding upload is blocked
   with an upgrade message; nothing is deleted.
6. **Two-tap rule (FR-UX-02):** from the dashboard on the phone,
   new job / search customer / change status / open a tool are each
   reachable within two taps.

## 4. M3 — Studio core tools (FR-TOOL-01–09, FR-TPL)

1. **Passport sheet:** upload a photo → crop → A4 sheet PDF.
   Expected: correct physical A4 size, cut guides, saved to the
   customer's page, **counts exactly one trial use** (uses-remaining
   drops by 1; previewing alone does not count).
2. **ID card:** front + back on **one A4 page** at actual size → PDF.
3. **A4 document:** photo a document → drag the four corner dots →
   Apply → clean B&W/colour PDF, multi-page in order.
4. **CV builder:** fill a CV, switch templates mid-way. Expected:
   entered data is **not lost**; export a PDF from each template;
   save a draft, reopen it later, edit and re-export.
5. **Ready-made documents:** produce a deed-style document, an
   application and an attestation certificate from their forms.
   Expected: correct layout each time; filled data saved on the
   customer's page.
6. **Template library:** all **10 categories** listed with ready-made
   templates. Shop creates its own template, saves it, reuses it in
   a later job. Shop B **cannot see** Shop A's template.
7. **OCR:** clear printed-text photo → correction step shown →
   export editable `.docx` **and** PDF.

## 5. M4 — Image, PDF & conversion suite (FR-TOOL-10–20)

1. **Government photo/signature:** photo exports at exactly
   **300×300 px**, signature at exactly **300×80 px**, each at or
   under the chosen KB target with the final size shown. Bulk batch
   of mixed files → one ZIP + correct per-file pass/fail list; the
   completed batch counts **one** use.
2. **Image resize:** by pixels and by percentage → exact requested
   dimensions. Recently used sizes are remembered per shop.
3. **Image compression:** compress to 50 KB, 100 KB and 200 KB
   targets → each file at or under its target.
4. **Image conversion:** JPG/PNG/WebP round-trip in bulk.
   **Image-to-PDF:** images land on A4 pages in the set order.
5. **PDF tools (all seven, one tabbed page `shop/tools/pdf`):**
   merge keeps page order; split produces the requested ranges;
   reorder saves the new order; compress produces a smaller file
   that opens; PDF-to-image exports **every** page; PDF-to-text
   extracts a text-based PDF (a scanned PDF is routed to OCR);
   page numbers appear in the chosen position on **every** page.
   (M7 note: the registry used to link each PDF tool to a
   `shop/tools/pdf-*` route that never existed — fixed by
   migration 008; the tools-home tiles must all open `shop/tools/pdf`.)
6. **Bijoy converter:** pasted text converts both ways, including
   common conjuncts. A formatted `.docx` (headings, bold, a table)
   converts with structure intact; the **preview step is shown
   before download** (formatting inside `.docx` is best-effort —
   see the honest limit in the tool itself).

## 6. M5 — Money (FR-PAY, §10, FR-TOOL-22)

1. **Trial cap:** during the trial, use one feature 15 times.
   Expected: the 16th attempt stops with a clear upgrade message
   **while the other features keep working**. A completed bulk ZIP
   counted as exactly one use (verify in §5 step 1).
2. **Trial expiry → lock:** force expiry on the staging test shop
   (staging DB only: `UPDATE shops SET trial_ends_at = NOW() - INTERVAL
   1 DAY WHERE id = <test shop id>` — the Admin Extend action only
   accepts 1–3650 days, so it cannot set a past date; or simply wait
   the trial out). Expected: the shop is **read-only** — dashboard, customer and
   job lists still open, but create/edit/upload/tool-use/download
   are blocked with the paywall screen (`locked`), which now links
   to `shop/billing` (M7 fix).
3. **Manual payment, 6 months:** locked shop → Billing → choose
   Pro → 6 months → pick bKash → the receiving number + exact
   amount are shown → submit sender number + transaction ID.
   Expected: payment appears in the Admin queue (`admin/payments`)
   as pending; the shop sees "submitted — waiting for verification".
4. **Admin confirm:** Admin opens the queue → Confirm.
   Expected: the shop unlocks, subscription expiry is **6 months**
   from confirmation, trial caps are gone, and a payment-verified
   email + in-app notice arrive. Repeat steps 3–4 with **1 year**:
   expiry is 1 year from confirmation and the amount is the stored
   1-year price (2× 6mo minus the Admin discount, default 15%).
5. **Admin reject:** submit a second payment → Admin Rejects with a
   reason. Expected: the shop is **not** unlocked and receives the
   rejection notice + email with the reason.
6. **Duplicate transaction ID:** submit a payment reusing an earlier
   transaction ID. Expected: flagged as a duplicate in the queue
   before confirm (migration 005).
7. **Method on/off:** Admin switches Rocket off
   (`admin/payment-methods`). Expected: Rocket disappears from the
   payment screen immediately; payments already submitted stay in
   the queue. Repeat for bKash, Nagad, Upay (one at a time).
8. **Ledger & reports:** create jobs with paid/due amounts today →
   `shop/reports` daily totals match the jobs created that day,
   including paid and due. Export CSV + PDF (blocked while locked).
9. **Limits:** add staff / customers / jobs past the plan limit.
   Expected: only the exceeding action is blocked with an upgrade
   message; no data is deleted.

## 7. M6 — Admin complete (FR-ADMIN)

1. **Dashboard:** `admin/dashboard` shows platform totals, revenue
   for the period, pending payments (linked to the queue) and newest
   signups.
2. **Shops:** list, detail, **Extend** (trial/paid, days + reason),
   **Ban / Suspend / Reactivate** (reason required — the shop gets
   an in-app notice + email with the reason). A suspended shop
   cannot sign in; its data is unchanged when reactivated.
   **Delete:** schedule with the 7-day notice (D14) → the shop can
   still export its data in that period → cancel, or delete after
   the date. Export a shop's data (CSV) from the detail page.
3. **Plans:** edit a price / limit. Expected: takes effect with **no
   code change**; the new price appears on the landing page
   (check §8 step 2) and on the in-app upgrade screen.
4. **Tools registry:** publish a new **link tool** (URL + frame /
   new tab) for Pro + Business only. Expected: it appears in the
   Shop Panel for those plans only. Unpublish it → it disappears
   from menus, while previously saved outputs stay on customer
   pages. (M7 note: `link_open_mode` now saves through
   `Tool::update()`; M6's direct-SQL workaround is still in place
   and harmless.)
5. **Templates:** create/edit/toggle a system template + category
   (icon picked from Lucide / Font Awesome only).
6. **Settings:** change trial days, currency, support contacts,
   landing headline, SMTP, maintenance mode. Expected: each takes
   effect without a code change. **Maintenance mode on:** shops see
   the 503 page; Super Admin still gets in.
7. **Announcements, activity log, reports:** publish an announcement
   → it shows on shop dashboards. Every plan/price change, payment
   confirm/reject, ban/suspend/delete and tool publish appears in
   the activity log. Platform reports + mail logs
   (`admin/reports/mail-logs`) show sent/error with the error text.
8. **Roles:** switch a Staff permission off → §2 step 5 re-check.

## 8. M7 — Launch hardening (this milestone)

1. **Landing page (guests):** signed out, open `/`. Expected:
   hero with the Admin-set headline, features grid, **live pricing**
   (Starter ৳499/6mo, Pro ৳899/6mo, Business ৳1,099/6mo as seeded —
   change one price in Admin → reload `/` → the new price shows),
   6mo/1yr toggle swaps the shown prices, trial CTA → register,
   "Presented by OpenIntelix" with the X link
   (https://x.com/openIntelix) in the footer, Bangla-first copy,
   language switcher works, theme switcher works (local-only).
2. **Landing page (signed in):** log in as a shop, then open `/`
   and `/pricing` directly. Expected: **redirected straight to the
   dashboard both times** — the landing page is never shown.
   Same for the Super Admin → `admin/dashboard`.
3. **Pricing page:** open `/pricing` signed out. Expected: the same
   live plans render as a standalone page.
4. **Signup CTA:** open `/signup-cta` signed out → register page;
   signed in → dashboard.
5. **{param} routes (proof):** as a shop, open
   `/shop/customers/view/3`, `/shop/jobs/view/12`,
   `/shop/receipt/12` (use real ids from §3). Expected: same pages
   as the `?route=…&id=…` forms. An exact route still wins over a
   parameterised one (e.g. `shop/tools` is not captured by any
   `{id}` pattern).
6. **Nav audit:** shop sidebar — Dashboard opens the dashboard
   (M7 fix: it pointed at Profile), Billing + Shop settings links
   present, every link resolves (no 404). Admin sidebar — Reports +
   Announcements present; `admin/activity` alias still works.
7. **Locked screen:** lock a test shop (§6 step 2) → open `locked`.
   Expected: the primary button goes to `shop/billing` (M7 fix —
   it used to link to Profile and say payment "arrives in M5").
8. **Backup restore (PRD §17/§19):**
   a. On **staging**, create a shop + customer + job + file.
   b. `bash scripts/backup.sh` → note the `backups/<stamp>/`
      directory; confirm `database.sql.gz`, `uploads.tar.gz` and
      `MANIFEST.txt` exist.
   c. Delete a customer row (or the whole test shop) in staging.
   d. `bash scripts/restore.sh backups/<stamp>` (type RESTORE).
   e. Expected: the customer/job/file are back; log in as the test
      shop and verify the dashboard totals match step (a); check
      the Admin dashboard too. Record the date + tester here.
   f. Confirm backups older than 7 days are pruned on the next run
      (`RETENTION_DAYS=7` default) and that `backups/` is not in
      the repo (git-ignored, M7).
9. **Security re-check (M7 pass):** repeat the isolation probes in
   §9 (Shop A vs Shop B, edited ids in the address bar). Confirm
   `.env` is not in git, `APP_DEBUG=false` on staging, no default
   admin password, no test payment numbers in Admin payment
   settings, HTTPS enforced on production, `public/` is the only
   web root.
10. **Responsive (FR-UX-01):** on the 360 px phone, open the
    dashboard, customer workspace, a tool page, the PDF reorder
    screen and the billing page. Expected: **no horizontal
    scrolling**, no desktop-only step; tables scroll inside their
    card; buttons are ≥ 44 px targets. Repeat on tablet + desktop.
11. **Theme + icons (§19):** repeat §2 step 6 on the landing page,
    shop panel and Admin panel, in both themes. Printed/exported
    files (passport sheet, receipts, CV, PDFs) are **identical on
    white** in both themes. Navigation, actions, statuses and tool
    icons render from Lucide, brand/solid from Font Awesome,
    consistently for the same concept; icon-only buttons have a
    tooltip/accessible label; **no functional icon is an emoji**.

## 9. §19 acceptance table (PRD §19 — the launch gate)

Tick each row only when the cited steps pass on **both** phone and
desktop. "§" = section of this file.

| # | PRD §19 criterion | Steps |
|---|---|---|
| 1 | New shop registers, 7-day trial starts, dashboard shows days remaining | §2.1, §8.1 |
| 2 | Each feature stops at exactly 15 uses in trial, others keep working; verified payment removes caps; bulk ZIP = 1 use | §6.1, §5.1 |
| 3 | Trial expiry locks to read-only; manual payment (sender no. + txn ID) appears in Admin queue; Admin confirm unlocks with correct expiry — 6mo **and** 1yr; rejected payment notifies with reason and does not unlock; duplicate txn ID flagged | §6.2–6.6 |
| 4 | Admin changes plan price, trial length, Staff permission — all take effect with no code change; price appears on landing | §7.3, §7.6, §8.1 |
| 5 | Two test shops cannot see each other's customers/jobs/files/saved work — including by editing a record ID in the address bar | §3.4–3.5, §8.9 |
| 6 | Staff cannot open shop money settings, manage subscription, or use a switched-off permission | §2.5, §7.8 |
| 7 | Customer workspace: work appears on the customer's page; partial name/mobile search finds customer + last job; new job reuses saved photo without re-upload | §3.4 |
| 8 | Passport sheet, ID card (front+back, one A4), A4 document export PDFs at correct physical size; CV exports from each template without losing data on switch; saved CV reopens for editing | §4.1–4.4 |
| 9 | Deed-style document, application, attestation certificate produced at correct layout; filled data saved on customer page | §4.5 |
| 10 | Gov photo 300×300, signature 300×80, at/under KB limit with final size shown; bulk mixed batch → one ZIP + correct pass/fail list | §5.1 |
| 11 | Bijoy converts both ways incl. conjuncts; formatted .docx converts with structure intact; preview shown before download | §5.6 |
| 12 | PDF tools: all seven pass (merge order, split ranges, reorder saves, compress smaller + opens, to-image every page, to-text extracts, page numbers on every page) | §5.5 |
| 13 | Image tools: resize px/% exact; compress to 50/100/200 KB at/under target; JPG/PNG/WebP bulk round-trip; image-to-PDF A4 in set order | §5.2–5.4 |
| 14 | Template library: 10 categories + ready-made templates; shop creates/saves/reuses own template; no other shop sees it | §4.6 |
| 15 | Admin publishes a link tool → appears for included plans only; unpublishing removes from menus, saved outputs remain | §7.4 |
| 16 | Each of bKash/Nagad/Upay/Rocket can be switched off and disappears from the payment screen; submitted payments stay in queue | §6.7 |
| 17 | Saved login: returning user goes straight to dashboard; logout / password change / ban / suspend ends it | §2.3 |
| 18 | Welcome, password-reset, payment-verified, payment-rejected, suspension-notice emails actually received via SMTP | §2.1, §2.4, §6.4, §6.5, §7.2 |
| 19 | Suspended shop cannot sign in, received the notice with reason, data unchanged on reactivation | §7.2 |
| 20 | OCR export produces editable .docx and PDF from clear printed text, correction step shown before export | §4.7 |
| 21 | Storage and staff limits block only the exceeding action + upgrade message; no data deleted | §3.5, §6.9 |
| 22 | Daily shop report totals match jobs created that day, incl. paid and due | §6.8 |
| 23 | Backup restore performed once on staging; restored shop data verified | §8.8 |
| 24 | Theme: System/Light/Dark switch applies instantly, no reload, survives logout/login + browser restart, follows user to second browser; System follows device live; no flash of wrong theme | §2.6, §8.11 |
| 25 | Palettes: Dark = Midnight Black main, Electric Blue second, Sunset Orange accent only; Light = Off White main, same Blue/Orange roles; prints/exports identical on white in both themes | §8.11 |
| 26 | Icons: Lucide for nav/actions/status/tools, Font Awesome for brand/solid, consistent per concept, visible in both themes, tooltips/labels on icon-only buttons, no emoji as functional icon | §8.11 |

## 10. Release gate (§18)

Do **not** release with: test payment numbers in Admin payment
settings, a default admin password, `APP_DEBUG=true`, maintenance
mode left on, or an untested backup restore (§8.8). Production
needs: real receiving numbers entered **only** in Admin payment
settings, SMTP credentials only in the server environment, HTTPS
enforced, backups on (daily cron of `scripts/backup.sh`, 7-day
retention, off-server copy). Ghostscript/Poppler availability is
checked at setup; the §12 fallbacks apply where absent.

## Run log

| Date | Tester | Build / commit | Scope run | Result | Notes |
|---|---|---|---|---|---|
| _YYYY-MM-DD_ | _name_ | _—_ | _e.g. §1–§2_ | _Pass/Fail_ | _—_ |
