-- ============================================================================
-- Meme Studio — seed data. Import AFTER schema.sql. ONLY TWO SQL FILES:
--   1. database/schema.sql  (tables)
--   2. database/seed.sql    (this file — everything else)
-- Merged 2026-12-04 from the old seed.sql + seeds/templates.sql +
-- migrations 005-008, which no longer exist as separate files.
--   Part A  roles, permissions, plans, payment methods, settings, tools
--           registry, template categories (was: seed.sql, M1)
--   Part B  17 system templates in the 10 categories (was: seeds/templates.sql, M3)
--   Part C  payments.duplicate_flag + renew setting (was: migration 005, M5)
--   Part D  shop deletion-notice columns + tools.link_open_mode (was: 006, M6)
--   Part E  shop_recent_sizes table (was: migration 007, M4)
--   Part F  PDF-tool route fix — all 7 PDF tools point at shop/tools/pdf
--           (was: migration 008, M7; Part A already seeds the fixed routes)
-- Safe to re-run: every INSERT uses ON DUPLICATE KEY UPDATE, every DDL
-- change is guarded by INFORMATION_SCHEMA / IF NOT EXISTS, and the UPDATE
-- in Part F only touches rows that still point at the old routes.
-- NO users and NO default admin password are seeded anywhere — run
-- php scripts/create_admin.php. Payment receiving numbers are EMPTY on
-- purpose — the Admin must fill them in (PRD §10.4, §18).
-- ============================================================================

SET NAMES utf8mb4;

-- ================================ Part A — core seed (M1) ================================

SET NAMES utf8mb4;

-- ------------------------------------------------------------------ roles --
INSERT INTO roles (id, name, display_name_en, display_name_bn) VALUES
(1, 'super_admin', 'Super Admin', 'সুপার অ্যাডমিন'),
(2, 'shop_owner', 'Shop Owner', 'দোকানের মালিক'),
(3, 'staff', 'Staff', 'কর্মচারী')
ON DUPLICATE KEY UPDATE display_name_en = VALUES(display_name_en), display_name_bn = VALUES(display_name_bn);

-- ------------------------------------------------------------ permissions --
INSERT INTO permissions (id, `key`, description_en, description_bn) VALUES
(1,  'dashboard.view',   'View the shop dashboard', 'দোকানের ড্যাশবোর্ড দেখা'),
(2,  'customers.view',   'View customers and the customer workspace', 'কাস্টমার দেখা'),
(3,  'customers.manage', 'Add and edit customers', 'কাস্টমার যোগ ও সম্পাদনা'),
(4,  'customers.delete', 'Delete customers (and their saved work)', 'কাস্টমার মুছে ফেলা'),
(5,  'jobs.view',        'View jobs and the job queue', 'জব দেখা'),
(6,  'jobs.create',      'Create jobs', 'জব তৈরি করা'),
(7,  'jobs.edit',        'Edit jobs', 'জব সম্পাদনা'),
(8,  'jobs.delete',      'Delete jobs', 'জব মুছে ফেলা'),
(9,  'jobs.status',      'Change job status', 'জবের অবস্থা পরিবর্তন'),
(10, 'tools.use',        'Use studio tools', 'স্টুডিও টুল ব্যবহার'),
(11, 'files.view',       'View and download files', 'ফাইল দেখা ও ডাউনলোড'),
(12, 'files.manage',     'Upload and delete files', 'ফাইল আপলোড ও মুছে ফেলা'),
(13, 'services.manage',  'Manage the shop price list / services', 'সেবার মূল্যতালিকা পরিচালনা'),
(14, 'shop.settings',    'Manage shop settings', 'দোকানের সেটিংস পরিচালনা'),
(15, 'shop.billing',     'Manage subscription and submit payments', 'সাবস্ক্রিপশন ও পেমেন্ট পরিচালনা'),
(16, 'staff.manage',     'Manage staff accounts', 'কর্মচারীর অ্যাকাউন্ট পরিচালনা'),
(17, 'reports.view',     'View shop money and reports', 'দোকানের হিসাব ও রিপোর্ট দেখা'),
(18, 'profile.view',     'View and edit own profile, language and theme', 'নিজের প্রোফাইল, ভাষা ও থিম'),
(19, 'admin.shops',      'Manage shops (view, extend, ban, suspend, delete)', 'দোকান পরিচালনা'),
(20, 'admin.plans',      'Manage plans, prices and limits', 'প্ল্যান ও মূল্য পরিচালনা'),
(21, 'admin.payments',   'Verify payments in the queue', 'পেমেন্ট যাচাই'),
(22, 'admin.tools',      'Manage the tools registry', 'টুল রেজিস্ট্রি পরিচালনা'),
(23, 'admin.templates',  'Manage system templates and categories', 'সিস্টেম টেমপ্লেট পরিচালনা'),
(24, 'admin.settings',   'Manage global settings', 'গ্লোবাল সেটিংস পরিচালনা'),
(25, 'admin.announcements', 'Post announcements to shops', 'ঘোষণা দেওয়া'),
(26, 'admin.activity',   'View the activity log', 'অ্যাক্টিভিটি লগ দেখা'),
(27, 'admin.reports',    'View platform reports', 'প্ল্যাটফর্ম রিপোর্ট দেখা')
ON DUPLICATE KEY UPDATE description_en = VALUES(description_en), description_bn = VALUES(description_bn);

-- --------------------------------------------------------- role_permissions --
-- Super Admin (role 1): admin.* + profile.view. Never shop-scoped perms.
-- Shop Owner (role 2): every shop permission (1-18). RBAC.php also grants
-- these implicitly, but they are seeded explicitly for transparency.
-- Staff (role 3): §6.2 launch defaults — customers/jobs/tools/files, but NO
-- delete (4, 8), NO services/shop settings/billing/staff (13-16), NO reports
-- (17), NO admin.*. The Admin may switch Staff permissions without code.
INSERT INTO role_permissions (role_id, permission_id) VALUES
(1,18),(1,19),(1,20),(1,21),(1,22),(1,23),(1,24),(1,25),(1,26),(1,27),
(2,1),(2,2),(2,3),(2,4),(2,5),(2,6),(2,7),(2,8),(2,9),(2,10),(2,11),(2,12),(2,13),(2,14),(2,15),(2,16),(2,17),(2,18),
(3,1),(3,2),(3,3),(3,5),(3,6),(3,7),(3,9),(3,10),(3,11),(3,12),(3,18)
ON DUPLICATE KEY UPDATE role_id = VALUES(role_id);

-- ------------------------------------------------------------------ plans --
-- Starting defaults only (PRD §10.1); Admin-changeable. 1yr = 2x6mo - 15%.
-- Limits: M1 seeds per ARCH §5; M5 reviews and finalises them (D15).
-- Limit convention: 0 = unlimited (max_jobs_per_month / max_customers).
INSERT INTO plans (id, slug, name_en, name_bn, price_6mo, price_1yr, discount_percent,
    max_staff, max_storage_gb, max_jobs_per_month, max_customers,
    features, support_level, is_active, display_order) VALUES
(1, 'starter', 'Starter', 'স্টার্টার', 499.00, 848.30, 15,
    1, 1.00, 200, 500,
    '{"pdf_suite": false, "bijoy": true, "bulk": false, "ocr": true, "templates": true}',
    'standard', 1, 1),
(2, 'pro', 'Pro', 'প্রো', 899.00, 1528.30, 15,
    3, 2.00, 500, 1500,
    '{"pdf_suite": true, "bijoy": true, "bulk": true, "ocr": true, "templates": true}',
    'standard', 1, 2),
(3, 'business', 'Business', 'বিজনেস', 1099.00, 1868.30, 15,
    5, 3.00, 0, 0,
    '{"pdf_suite": true, "bijoy": true, "bulk": true, "ocr": true, "templates": true}',
    'priority', 1, 3)
ON DUPLICATE KEY UPDATE
    name_en = VALUES(name_en), name_bn = VALUES(name_bn),
    price_6mo = VALUES(price_6mo), price_1yr = VALUES(price_1yr);

-- --------------------------------------------------------- payment_methods --
-- Receiving numbers are EMPTY on purpose — the Admin must fill them in
-- Settings — Payments. Never seed a real number (PRD §10.4, §18).
INSERT INTO payment_methods (id, name, slug, receiving_number, instructions, is_enabled, display_order) VALUES
(1, 'bKash', 'bkash', NULL, 'Send Money to the bKash number shown, then submit your sender number and transaction ID.', 1, 1),
(2, 'Nagad', 'nagad', NULL, 'Send Money to the Nagad number shown, then submit your sender number and transaction ID.', 1, 2),
(3, 'Upay', 'upay', NULL, 'Send Money to the Upay number shown, then submit your sender number and transaction ID.', 1, 3),
(4, 'Rocket', 'rocket', NULL, 'Send Money to the Rocket number shown, then submit your sender number and transaction ID.', 1, 4)
ON DUPLICATE KEY UPDATE name = VALUES(name), instructions = VALUES(instructions);

-- --------------------------------------------------------------- settings --
-- SMTP password is NOT a setting — it lives only in .env (FR-MAIL-01).
INSERT INTO settings (`key`, `value`, `group`) VALUES
('site_name', 'Meme Studio', 'general'),
('currency', '৳', 'general'),
('support_whatsapp', '', 'general'),
('support_email', '', 'general'),
('maintenance_mode', '0', 'general'),
('remember_days', '30', 'general'),
('trial_days', '7', 'trial'),
('trial_uses_per_feature', '15', 'trial'),
('trial_feature_set', 'pro', 'trial'),
('one_year_discount_percent', '15', 'trial'),
('delete_notice_days', '7', 'trial'),
('smtp_host', '', 'email'),
('smtp_port', '587', 'email'),
('smtp_encryption', 'tls', 'email'),
('smtp_username', '', 'email'),
('smtp_from_address', '', 'email'),
('smtp_from_name', 'Meme Studio', 'email'),
('gov_photo_width', '300', 'tools'),
('gov_photo_height', '300', 'tools'),
('gov_signature_width', '300', 'tools'),
('gov_signature_height', '80', 'tools'),
('gov_photo_kb_target', '100', 'tools'),
('max_bulk_files', '50', 'tools'),
('max_image_mb', '10', 'tools'),
('max_pdf_mb', '25', 'tools'),
('max_pdf_pages', '200', 'tools'),
('landing_headline_en', 'Your studio shop, in one place.', 'content'),
('landing_headline_bn', 'আপনার স্টুডিও দোকান, এক জায়গায়।', 'content')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), `group` = VALUES(`group`);

-- -------------------------------------------------------- tools registry --
-- All 20 ARCH §7 keys. bn+en names, Lucide icons, routes, published=1,
-- plans = all three tiers, trial_available=1 (trial gets the Pro set, D4).
-- M7: the seven PDF tools share ONE page (shop/tools/pdf, tabbed — M4
-- PdfToolsController). Part F below applies the same route fix, so this
-- file alone is enough for a fresh install.
INSERT INTO tools (`key`, name_en, name_bn, description_en, description_bn,
    icon_library, icon_name, route, type, link_url, display_order, published, plans, trial_available) VALUES
('passport', 'Passport Photo Sheet', 'পাসপোর্ট ছবির শিট',
    'Crop a photo and place copies on an A4 sheet with cut guides.', 'ছবি ক্রপ করে কাট গাইডসহ A4 শিটে সাজান।',
    'lucide', 'camera', 'shop/tools/passport', 'built-in', NULL, 1, 1, '[1,2,3]', 1),
('idcard', 'ID Card Layout', 'আইডি কার্ড লেআউট',
    'Place ID card front and back at actual size on one A4 page.', 'আইডি কার্ডের সামনে-পেছনে আসল সাইজে এক A4 পাতায় বসান।',
    'lucide', 'credit-card', 'shop/tools/idcard', 'built-in', NULL, 2, 1, '[1,2,3]', 1),
('a4doc', 'A4 Document Clean-up', 'A4 ডকুমেন্ট পরিষ্কার',
    'Straighten a phone photo of a document into a clean A4 page.', 'ডকুমেন্টের ফোনের ছবি সোজা করে পরিষ্কার A4 পাতা বানান।',
    'lucide', 'scan-text', 'shop/tools/a4doc', 'built-in', NULL, 3, 1, '[1,2,3]', 1),
('cv', 'CV Builder', 'সিভি বিল্ডার',
    'Build a CV from a form and export it as a clean PDF.', 'ফরম পূরণ করে সিভি বানান ও PDF ডাউনলোড করুন।',
    'lucide', 'briefcase', 'shop/tools/cv', 'built-in', NULL, 4, 1, '[1,2,3]', 1),
('docs', 'Ready-made Documents', 'রেডিমেড ডকুমেন্ট',
    'Fill a form and print deeds, applications and certificates.', 'ফরম পূরণ করে দলিল, আবেদন ও প্রত্যয়নপত্র প্রিন্ট করুন।',
    'lucide', 'scroll-text', 'shop/tools/docs', 'built-in', NULL, 5, 1, '[1,2,3]', 1),
('govphoto', 'Gov Photo & Signature', 'সরকারি ছবি ও স্বাক্ষর',
    'Make 300x300 photos and 300x80 signatures under the KB limit, in bulk.', '৩০০×৩০০ ছবি ও ৩০০×৮০ স্বাক্ষর KB লিমিটে, একসাথে অনেকগুলো।',
    'lucide', 'image', 'shop/tools/govphoto', 'built-in', NULL, 6, 1, '[1,2,3]', 1),
('bijoy', 'Bijoy–Unicode Converter', 'বিজয়–ইউনিকোড কনভার্টার',
    'Convert text and Word files between Bijoy and Unicode.', 'বিজয় ও ইউনিকোডের মধ্যে লেখা ও Word ফাইল কনভার্ট করুন।',
    'lucide', 'languages', 'shop/tools/bijoy', 'built-in', NULL, 7, 1, '[1,2,3]', 1),
('pdf_merge', 'Merge PDF', 'PDF একত্র করা',
    'Combine two or more PDF files into one, in your order.', 'দুই বা ততোধিক PDF এক ফাইলে একত্র করুন।',
    'lucide', 'copy', 'shop/tools/pdf', 'built-in', NULL, 8, 1, '[1,2,3]', 1),
('pdf_split', 'Split PDF', 'PDF ভাগ করা',
    'Split one PDF into separate files by page range.', 'একটি PDF পেজ রেঞ্জ অনুযায়ী ভাগ করুন।',
    'lucide', 'scissors', 'shop/tools/pdf', 'built-in', NULL, 9, 1, '[1,2,3]', 1),
('pdf_reorder', 'Reorder PDF Pages', 'PDF পেজ সাজানো',
    'Drag pages into a new order and save the rearranged PDF.', 'পেজ টেনে নতুন ক্রমে সাজিয়ে PDF সংরক্ষণ করুন।',
    'lucide', 'arrow-up-down', 'shop/tools/pdf', 'built-in', NULL, 10, 1, '[1,2,3]', 1),
('pdf_compress', 'Compress PDF', 'PDF ছোট করা',
    'Reduce a PDF file size, showing before and after sizes.', 'PDF ফাইলের সাইজ কমান, আগে-পরের সাইজ দেখে।',
    'lucide', 'shrink', 'shop/tools/pdf', 'built-in', NULL, 11, 1, '[1,2,3]', 1),
('pdf_to_image', 'PDF to Image', 'PDF থেকে ছবি',
    'Export each PDF page as a JPG or PNG image.', 'PDF-এর প্রতিটি পেজ JPG বা PNG ছবি হিসেবে নিন।',
    'lucide', 'file-image', 'shop/tools/pdf', 'built-in', NULL, 12, 1, '[1,2,3]', 1),
('pdf_to_text', 'PDF to Text', 'PDF থেকে লেখা',
    'Extract the text of a text-based PDF into an editable file.', 'টেক্সট PDF থেকে লেখা বের করে সম্পাদনাযোগ্য ফাইলে নিন।',
    'lucide', 'file-text', 'shop/tools/pdf', 'built-in', NULL, 13, 1, '[1,2,3]', 1),
('pdf_pagenum', 'Add Page Numbers', 'পেজ নম্বর যোগ',
    'Stamp page numbers on every page of a PDF.', 'PDF-এর প্রতিটি পেজে পেজ নম্বর বসান।',
    'lucide', 'hash', 'shop/tools/pdf', 'built-in', NULL, 14, 1, '[1,2,3]', 1),
('img_resize', 'Image Resize', 'ছবির সাইজ পরিবর্তন',
    'Resize images by pixels or percentage, one by one or in bulk.', 'ছবি পিক্সেল বা শতাংশে ছোট-বড় করুন, একক বা একসাথে।',
    'lucide', 'scaling', 'shop/tools/img-resize', 'built-in', NULL, 15, 1, '[1,2,3]', 1),
('img_compress', 'Image Compression', 'ছবি কমপ্রেস',
    'Compress images to 50, 100, 200 KB or a custom KB target.', 'ছবি ৫০, ১০০, ২০০ KB বা নিজের KB লক্ষ্যে কমপ্রেস করুন।',
    'lucide', 'minimize-2', 'shop/tools/img-compress', 'built-in', NULL, 16, 1, '[1,2,3]', 1),
('img_convert', 'Image Conversion', 'ছবি কনভার্ট',
    'Convert images between JPG, PNG and WebP, one by one or in bulk.', 'ছবি JPG, PNG ও WebP-এর মধ্যে কনভার্ট করুন।',
    'lucide', 'repeat', 'shop/tools/img-convert', 'built-in', NULL, 17, 1, '[1,2,3]', 1),
('img_to_pdf', 'Image to PDF', 'ছবি থেকে PDF',
    'Combine images into a single PDF on A4 pages.', 'ছবিগুলো একত্র করে A4 পেজের PDF বানান।',
    'lucide', 'file-output', 'shop/tools/img-to-pdf', 'built-in', NULL, 18, 1, '[1,2,3]', 1),
('ocr', 'Text from Photo (OCR)', 'ছবি থেকে লেখা (OCR)',
    'Read handwritten or printed text from a photo into editable text.', 'ছবির হাতের বা ছাপা লেখা পড়ে সম্পাদনাযোগ্য লেখায় নিন।',
    'lucide', 'scan-line', 'shop/tools/ocr', 'built-in', NULL, 19, 1, '[1,2,3]', 1),
('templates', 'Template Library', 'টেমপ্লেট লাইব্রেরি',
    'Ready-made templates in 10 categories, plus your own saved templates.', '১০ ক্যাটাগরির রেডিমেড টেমপ্লেট, সাথে আপনার নিজের সংরক্ষিত টেমপ্লেট।',
    'lucide', 'layout-template', 'shop/templates', 'built-in', NULL, 20, 1, '[1,2,3]', 1)
ON DUPLICATE KEY UPDATE
    name_en = VALUES(name_en), name_bn = VALUES(name_bn),
    icon_library = VALUES(icon_library), icon_name = VALUES(icon_name),
    route = VALUES(route), display_order = VALUES(display_order),
    published = VALUES(published), plans = VALUES(plans),
    trial_available = VALUES(trial_available);

-- ----------------------------------------------------- template categories --
-- The 10 ready-made categories (PRD §8.14). NO templates yet — M3 seeds them.
INSERT INTO template_categories (id, name_en, name_bn, icon_library, icon_name, display_order, is_active) VALUES
(1, 'Passport and stamp photo sheets', 'পাসপোর্ট ও স্ট্যাম্প ছবির শিট', 'lucide', 'camera', 1, 1),
(2, 'ID card layouts', 'আইডি কার্ড লেআউট', 'lucide', 'credit-card', 2, 1),
(3, 'CV and resume', 'সিভি ও রিজিউমে', 'lucide', 'briefcase', 3, 1),
(4, 'Certificates', 'সার্টিফিকেট', 'lucide', 'award', 4, 1),
(5, 'Invitation cards', 'আমন্ত্রণ কার্ড', 'lucide', 'mail', 5, 1),
(6, 'Business cards', 'বিজনেস কার্ড', 'lucide', 'contact', 6, 1),
(7, 'Banners and posters', 'ব্যানার ও পোস্টার', 'lucide', 'flag', 7, 1),
(8, 'Flyers and leaflets', 'ফ্লায়ার ও লিফলেট', 'lucide', 'newspaper', 8, 1),
(9, 'Social media posts', 'সোশ্যাল মিডিয়া পোস্ট', 'lucide', 'share-2', 9, 1),
(10, 'Document and form layouts', 'ডকুমেন্ট ও ফরম লেআউট', 'lucide', 'file-text', 10, 1)
ON DUPLICATE KEY UPDATE name_en = VALUES(name_en), name_bn = VALUES(name_bn);

-- ============================ Part B — system templates (M3) =============================

INSERT INTO templates (id, category_id, name_en, name_bn, layout_data, is_system, is_active) VALUES
(1, 1, 'Passport Sheet — 8 copies (A4)', 'পাসপোর্ট শিট — ৮ কপি (A4)', '{"design": "passport-sheet", "paper": "A4", "supports_photo": true, "html": "<div><h1>Passport Sheet</h1><p>8 copies, A4, with cut guides. Use the Passport tool to place the photo.</p></div>", "fields": []}', 1, 1),
(2, 1, 'Stamp Sheet — 12 copies (A4)', 'স্ট্যাম্প শিট — ১২ কপি (A4)', '{"design": "stamp-sheet", "paper": "A4", "supports_photo": true, "html": "<div><h1>Stamp Sheet</h1><p>12 copies, A4, with cut guides. Use the Passport tool with the stamp preset.</p></div>", "fields": []}', 1, 1),
(3, 2, 'ID Card — Front + Back on A4', 'আইডি কার্ড — সামনে + পেছনে এক A4 পাতায়', '{"design": "idcard-both", "paper": "A4", "supports_photo": true, "html": "<div><h1>ID Card Layout</h1><p>Front and back at actual size (85.6 x 54 mm) on one A4 page. Use the ID Card tool.</p></div>", "fields": []}', 1, 1),
(4, 2, 'ID Card — Front Only on A4', 'আইডি কার্ড — শুধু সামনে এক A4 পাতায়', '{"design": "idcard-front", "paper": "A4", "supports_photo": true, "html": "<div><h1>ID Card Layout — Front Only</h1><p>Front at actual size (85.6 x 54 mm) on one A4 page. Use the ID Card tool.</p></div>", "fields": []}', 1, 1),
(5, 3, 'CV — Classic (Blue)', 'সিভি — ক্লাসিক (নীল)', '{"design": "cv-classic", "paper": "A4", "supports_photo": true, "html": "<div style=\\"font-family:dejavusans,helvetica,sans-serif;color:#1B1713;\\">\\n<div style=\\"background:#244BB5;color:#fff;padding:18px;\\"><h1 style=\\"font-size:22px;margin:0;\\">{{full_name}}</h1><p style=\\"margin:4px 0 0;\\">{{title}}</p></div>\\n<div style=\\"padding:16px;\\">{{photo}}<p>{{phone}} | {{email}} | {{address}}</p>\\n<h2 style=\\"color:#244BB5;border-bottom:2px solid #244BB5;\\">Summary</h2><p>{{summary}}</p>\\n<h2 style=\\"color:#244BB5;border-bottom:2px solid #244BB5;\\">Education</h2><p>{{education}}</p>\\n<h2 style=\\"color:#244BB5;border-bottom:2px solid #244BB5;\\">Experience</h2><p>{{experience}}</p>\\n<h2 style=\\"color:#244BB5;border-bottom:2px solid #244BB5;\\">Skills</h2><p>{{skills}}</p></div></div>", "fields": [{"key": "full_name", "label_en": "Full name", "label_bn": "পুরো নাম", "type": "text", "required": true}, {"key": "title", "label_en": "Job title", "label_bn": "পদের নাম", "type": "text", "required": false}, {"key": "phone", "label_en": "Phone", "label_bn": "ফোন", "type": "text", "required": false}, {"key": "email", "label_en": "Email", "label_bn": "ইমেইল", "type": "text", "required": false}, {"key": "address", "label_en": "Address", "label_bn": "ঠিকানা", "type": "text", "required": false}, {"key": "summary", "label_en": "Summary", "label_bn": "সংক্ষিপ্ত পরিচিতি", "type": "textarea", "required": false}, {"key": "skills", "label_en": "Skills", "label_bn": "দক্ষতা", "type": "textarea", "required": false}, {"key": "education", "label_en": "Education", "label_bn": "শিক্ষা", "type": "textarea", "required": false}, {"key": "experience", "label_en": "Experience", "label_bn": "অভিজ্ঞতা", "type": "textarea", "required": false}]}', 1, 1),
(6, 3, 'CV — Modern (Dark Sidebar)', 'সিভি — মডার্ন (গাঢ় সাইডবার)', '{"design": "cv-modern", "paper": "A4", "supports_photo": true, "html": "<div style=\\"font-family:dejavusans,helvetica,sans-serif;color:#1B1713;\\">\\n<table width=\\"100%\\" cellpadding=\\"0\\" cellspacing=\\"0\\"><tr>\\n<td width=\\"32%\\" style=\\"background:#16110E;color:#F5F1EA;padding:18px;vertical-align:top;\\">{{photo}}\\n<h2 style=\\"color:#F28B45;\\">Contact</h2><p>{{phone}}<br>{{email}}<br>{{address}}</p>\\n<h2 style=\\"color:#F28B45;\\">Skills</h2><p>{{skills}}</p></td>\\n<td style=\\"padding:18px;vertical-align:top;\\"><h1 style=\\"font-size:24px;margin:0;\\">{{full_name}}</h1>\\n<p style=\\"color:#244BB5;\\">{{title}}</p><h2>Summary</h2><p>{{summary}}</p>\\n<h2>Education</h2><p>{{education}}</p><h2>Experience</h2><p>{{experience}}</p></td>\\n</tr></table></div>", "fields": [{"key": "full_name", "label_en": "Full name", "label_bn": "পুরো নাম", "type": "text", "required": true}, {"key": "title", "label_en": "Job title", "label_bn": "পদের নাম", "type": "text", "required": false}, {"key": "phone", "label_en": "Phone", "label_bn": "ফোন", "type": "text", "required": false}, {"key": "email", "label_en": "Email", "label_bn": "ইমেইল", "type": "text", "required": false}, {"key": "address", "label_en": "Address", "label_bn": "ঠিকানা", "type": "text", "required": false}, {"key": "summary", "label_en": "Summary", "label_bn": "সংক্ষিপ্ত পরিচিতি", "type": "textarea", "required": false}, {"key": "skills", "label_en": "Skills", "label_bn": "দক্ষতা", "type": "textarea", "required": false}, {"key": "education", "label_en": "Education", "label_bn": "শিক্ষা", "type": "textarea", "required": false}, {"key": "experience", "label_en": "Experience", "label_bn": "অভিজ্ঞতা", "type": "textarea", "required": false}]}', 1, 1),
(7, 3, 'CV — Minimal (No Photo)', 'সিভি — মিনিমাল (ছবি ছাড়া)', '{"design": "cv-minimal", "paper": "A4", "supports_photo": false, "html": "<div style=\\"font-family:dejavusans,helvetica,sans-serif;color:#1B1713;padding:20px;\\">\\n<h1 style=\\"font-size:24px;margin:0;\\">{{full_name}}</h1><p>{{title}}</p>\\n<p>{{phone}} | {{email}} | {{address}}</p><hr>\\n<p>{{summary}}</p><h2>Education</h2><p>{{education}}</p>\\n<h2>Experience</h2><p>{{experience}}</p><h2>Skills</h2><p>{{skills}}</p></div>", "fields": [{"key": "full_name", "label_en": "Full name", "label_bn": "পুরো নাম", "type": "text", "required": true}, {"key": "title", "label_en": "Job title", "label_bn": "পদের নাম", "type": "text", "required": false}, {"key": "phone", "label_en": "Phone", "label_bn": "ফোন", "type": "text", "required": false}, {"key": "email", "label_en": "Email", "label_bn": "ইমেইল", "type": "text", "required": false}, {"key": "address", "label_en": "Address", "label_bn": "ঠিকানা", "type": "text", "required": false}, {"key": "summary", "label_en": "Summary", "label_bn": "সংক্ষিপ্ত পরিচিতি", "type": "textarea", "required": false}, {"key": "skills", "label_en": "Skills", "label_bn": "দক্ষতা", "type": "textarea", "required": false}, {"key": "education", "label_en": "Education", "label_bn": "শিক্ষা", "type": "textarea", "required": false}, {"key": "experience", "label_en": "Experience", "label_bn": "অভিজ্ঞতা", "type": "textarea", "required": false}]}', 1, 1),
(8, 3, 'CV — Professional (Orange)', 'সিভি — প্রফেশনাল (কমলা)', '{"design": "cv-professional", "paper": "A4", "supports_photo": true, "html": "<div style=\\"font-family:dejavusans,helvetica,sans-serif;color:#1B1713;\\">\\n<div style=\\"border-bottom:4px solid #F28B45;padding:16px;\\">{{photo}}\\n<h1 style=\\"font-size:24px;margin:0;\\">{{full_name}}</h1><p>{{title}}</p>\\n<p>{{phone}} | {{email}} | {{address}}</p></div>\\n<div style=\\"padding:16px;\\"><h2 style=\\"color:#F28B45;\\">Profile</h2><p>{{summary}}</p>\\n<h2 style=\\"color:#F28B45;\\">Education</h2><p>{{education}}</p>\\n<h2 style=\\"color:#F28B45;\\">Work Experience</h2><p>{{experience}}</p>\\n<h2 style=\\"color:#F28B45;\\">Skills</h2><p>{{skills}}</p></div></div>", "fields": [{"key": "full_name", "label_en": "Full name", "label_bn": "পুরো নাম", "type": "text", "required": true}, {"key": "title", "label_en": "Job title", "label_bn": "পদের নাম", "type": "text", "required": false}, {"key": "phone", "label_en": "Phone", "label_bn": "ফোন", "type": "text", "required": false}, {"key": "email", "label_en": "Email", "label_bn": "ইমেইল", "type": "text", "required": false}, {"key": "address", "label_en": "Address", "label_bn": "ঠিকানা", "type": "text", "required": false}, {"key": "summary", "label_en": "Summary", "label_bn": "সংক্ষিপ্ত পরিচিতি", "type": "textarea", "required": false}, {"key": "skills", "label_en": "Skills", "label_bn": "দক্ষতা", "type": "textarea", "required": false}, {"key": "education", "label_en": "Education", "label_bn": "শিক্ষা", "type": "textarea", "required": false}, {"key": "experience", "label_en": "Experience", "label_bn": "অভিজ্ঞতা", "type": "textarea", "required": false}]}', 1, 1),
(9, 4, 'Award Certificate', 'পুরস্কার সার্টিফিকেট', '{"design": "certificate-award", "paper": "A4", "supports_photo": false, "html": "<div style=\\"font-family:dejavusans,helvetica,sans-serif;color:#1B1713;text-align:center;border:3px solid #244BB5;padding:30px;\\">\\n<h1 style=\\"font-size:26px;color:#244BB5;\\">Certificate of Award</h1><p>This certificate is awarded to</p>\\n<h2>{{name}}</h2><p>for {{achievement}}</p><p>Date: {{date}}</p></div>", "fields": [{"key": "name", "label_en": "Name", "label_bn": "নাম", "type": "text", "required": true}, {"key": "achievement", "label_en": "Achievement", "label_bn": "অর্জন", "type": "text", "required": true}, {"key": "date", "label_en": "Date", "label_bn": "তারিখ", "type": "date", "required": true}]}', 1, 1),
(10, 5, 'Wedding Invitation', 'বিয়ের আমন্ত্রণপত্র', '{"design": "invitation-wedding", "paper": "A4", "supports_photo": false, "html": "<div style=\\"font-family:dejavusans,helvetica,sans-serif;color:#1B1713;text-align:center;padding:30px;\\">\\n<h1 style=\\"font-size:24px;color:#F28B45;\\">Wedding Invitation</h1>\\n<p>You are cordially invited to the wedding of</p><h2>{{bride_groom}}</h2>\\n<p>Date: {{date}}<br>Venue: {{venue}}</p></div>", "fields": [{"key": "bride_groom", "label_en": "Bride & groom", "label_bn": "কনে ও বর", "type": "text", "required": true}, {"key": "date", "label_en": "Date", "label_bn": "তারিখ", "type": "date", "required": true}, {"key": "venue", "label_en": "Venue", "label_bn": "স্থান", "type": "text", "required": true}]}', 1, 1),
(11, 6, 'Business Card', 'বিজনেস কার্ড', '{"design": "business-card", "paper": "A4", "supports_photo": false, "html": "<div style=\\"font-family:dejavusans,helvetica,sans-serif;color:#1B1713;border:1px solid #999;padding:16px;width:340px;\\">\\n<h2 style=\\"margin:0;\\">{{name}}</h2><p style=\\"color:#244BB5;\\">{{title}}</p>\\n<p>{{business}}<br>{{phone}} | {{address}}</p></div>", "fields": [{"key": "name", "label_en": "Name", "label_bn": "নাম", "type": "text", "required": true}, {"key": "title", "label_en": "Title", "label_bn": "পদবি", "type": "text", "required": false}, {"key": "business", "label_en": "Business", "label_bn": "প্রতিষ্ঠান", "type": "text", "required": true}, {"key": "phone", "label_en": "Phone", "label_bn": "ফোন", "type": "text", "required": false}, {"key": "address", "label_en": "Address", "label_bn": "ঠিকানা", "type": "text", "required": false}]}', 1, 1),
(12, 7, 'Shop Banner / Poster', 'দোকানের ব্যানার / পোস্টার', '{"design": "banner-shop", "paper": "A4", "supports_photo": false, "html": "<div style=\\"font-family:dejavusans,helvetica,sans-serif;color:#fff;background:#244BB5;text-align:center;padding:30px;\\">\\n<h1 style=\\"font-size:28px;\\">{{headline}}</h1><p>{{details}}</p><p>{{phone}}</p></div>", "fields": [{"key": "headline", "label_en": "Headline", "label_bn": "শিরোনাম", "type": "text", "required": true}, {"key": "details", "label_en": "Details", "label_bn": "বিবরণ", "type": "textarea", "required": false}, {"key": "phone", "label_en": "Phone", "label_bn": "ফোন", "type": "text", "required": false}]}', 1, 1),
(13, 8, 'Offer Flyer', 'অফার ফ্লায়ার', '{"design": "flyer-offer", "paper": "A4", "supports_photo": false, "html": "<div style=\\"font-family:dejavusans,helvetica,sans-serif;color:#1B1713;text-align:center;padding:24px;\\">\\n<h1 style=\\"font-size:24px;color:#F28B45;\\">{{headline}}</h1><p>{{details}}</p>\\n<p>Valid until: {{valid_until}}</p><p>{{shop_name}} — {{phone}}</p></div>", "fields": [{"key": "headline", "label_en": "Headline", "label_bn": "শিরোনাম", "type": "text", "required": true}, {"key": "details", "label_en": "Details", "label_bn": "বিবরণ", "type": "textarea", "required": false}, {"key": "valid_until", "label_en": "Valid until", "label_bn": "মেয়াদ", "type": "date", "required": false}, {"key": "shop_name", "label_en": "Shop name", "label_bn": "দোকানের নাম", "type": "text", "required": false}, {"key": "phone", "label_en": "Phone", "label_bn": "ফোন", "type": "text", "required": false}]}', 1, 1),
(14, 9, 'Facebook Offer Post', 'ফেসবুক অফার পোস্ট', '{"design": "social-offer", "paper": "A4", "supports_photo": false, "html": "<div style=\\"font-family:dejavusans,helvetica,sans-serif;color:#fff;background:#16110E;text-align:center;padding:30px;\\">\\n<h1 style=\\"font-size:24px;color:#F28B45;\\">{{headline}}</h1><p>{{details}}</p><p>{{phone}}</p></div>", "fields": [{"key": "headline", "label_en": "Headline", "label_bn": "শিরোনাম", "type": "text", "required": true}, {"key": "details", "label_en": "Details", "label_bn": "বিবরণ", "type": "textarea", "required": false}, {"key": "phone", "label_en": "Phone", "label_bn": "ফোন", "type": "text", "required": false}]}', 1, 1),
(15, 10, 'Dolil — Deed / Agreement (Legal)', 'দলিল — দলিল / চুক্তিপত্র (লিগ্যাল)', '{"design": "dolil", "paper": "Legal", "supports_photo": false, "html": "<div style=\\"font-family:dejavusans,helvetica,sans-serif;color:#1B1713;text-align:center;\\">\\n<h1 style=\\"font-size:20px;\\">{{deed_type}}</h1><p>তারিখ: {{deed_date}}</p></div>\\n<div style=\\"font-family:dejavusans,helvetica,sans-serif;color:#1B1713;line-height:1.8;\\">\\n<p>প্রথম পক্ষ (বিক্রেতা): <b>{{seller_name}}</b>, পিতা: {{seller_father}}</p>\\n<p>দ্বিতীয় পক্ষ (ক্রেতা): <b>{{buyer_name}}</b>, পিতা: {{buyer_father}}</p>\\n<p>ঠিকানা: {{address}}</p><p>সম্পত্তির বিবরণ: {{property_detail}}</p>\\n<p>মূল্য: {{amount}} টাকা</p>\\n<p>সাক্ষী ১: {{witness_1}} &nbsp;&nbsp; সাক্ষী ২: {{witness_2}}</p>\\n<p style=\\"margin-top:40px;\\">প্রথম পক্ষের স্বাক্ষর: ___________ &nbsp;&nbsp; দ্বিতীয় পক্ষের স্বাক্ষর: ___________</p></div>", "fields": [{"key": "deed_type", "label_en": "Deed type", "label_bn": "দলিলের ধরন", "type": "select", "required": true, "options": ["বিক্রয় দলিল", "দানপত্র", "হেবা", "বায়না", "চুক্তিপত্র"]}, {"key": "seller_name", "label_en": "Seller / first party name", "label_bn": "বিক্রেতা / প্রথম পক্ষের নাম", "type": "text", "required": true}, {"key": "seller_father", "label_en": "Seller''s father name", "label_bn": "বিক্রেতার পিতার নাম", "type": "text", "required": true}, {"key": "buyer_name", "label_en": "Buyer / second party name", "label_bn": "ক্রেতা / দ্বিতীয় পক্ষের নাম", "type": "text", "required": true}, {"key": "buyer_father", "label_en": "Buyer''s father name", "label_bn": "ক্রেতার পিতার নাম", "type": "text", "required": true}, {"key": "address", "label_en": "Address", "label_bn": "ঠিকানা", "type": "text", "required": true}, {"key": "property_detail", "label_en": "Property detail", "label_bn": "সম্পত্তির বিবরণ", "type": "textarea", "required": true}, {"key": "amount", "label_en": "Amount (taka)", "label_bn": "মূল্য (টাকা)", "type": "text", "required": true}, {"key": "deed_date", "label_en": "Date", "label_bn": "তারিখ", "type": "date", "required": true}, {"key": "witness_1", "label_en": "Witness 1", "label_bn": "সাক্ষী ১", "type": "text", "required": false}, {"key": "witness_2", "label_en": "Witness 2", "label_bn": "সাক্ষী ২", "type": "text", "required": false}]}', 1, 1),
(16, 10, 'Abedon — Job / General Application (A4)', 'আবেদন — চাকরি / সাধারণ আবেদন (A4)', '{"design": "abedon", "paper": "A4", "supports_photo": false, "html": "<div style=\\"font-family:dejavusans,helvetica,sans-serif;color:#1B1713;line-height:1.8;\\">\\n<p>তারিখ: {{app_date}}</p><p>বরাবর,<br>{{recipient}}</p><p>বিষয়: {{subject}}</p>\\n<p>জনাব,<br>{{body}}</p><p>বিনীত নিবেদক,<br><b>{{applicant_name}}</b><br>পিতা: {{father_name}}<br>মাতা: {{mother_name}}<br>ঠিকানা: {{address}}<br>মোবাইল: {{mobile}}</p></div>", "fields": [{"key": "applicant_name", "label_en": "Applicant name", "label_bn": "আবেদনকারীর নাম", "type": "text", "required": true}, {"key": "father_name", "label_en": "Father''s name", "label_bn": "পিতার নাম", "type": "text", "required": true}, {"key": "mother_name", "label_en": "Mother''s name", "label_bn": "মাতার নাম", "type": "text", "required": true}, {"key": "address", "label_en": "Address", "label_bn": "ঠিকানা", "type": "text", "required": true}, {"key": "mobile", "label_en": "Mobile", "label_bn": "মোবাইল", "type": "text", "required": true}, {"key": "recipient", "label_en": "To (recipient)", "label_bn": "বরাবর", "type": "text", "required": true}, {"key": "subject", "label_en": "Subject", "label_bn": "বিষয়", "type": "text", "required": true}, {"key": "body", "label_en": "Body", "label_bn": "আবেদনের বিবরণ", "type": "textarea", "required": true}, {"key": "app_date", "label_en": "Date", "label_bn": "তারিখ", "type": "date", "required": true}]}', 1, 1),
(17, 10, 'Prottoyon Potro — Attestation Certificate (A4)', 'প্রত্যয়নপত্র — সার্টিফিকেট (A4)', '{"design": "prottoyon", "paper": "A4", "supports_photo": false, "html": "<div style=\\"font-family:dejavusans,helvetica,sans-serif;color:#1B1713;text-align:center;\\">\\n<h1 style=\\"font-size:22px;\\">প্রত্যয়নপত্র</h1><p>তারিখ: {{issue_date}}</p></div>\\n<div style=\\"font-family:dejavusans,helvetica,sans-serif;color:#1B1713;line-height:1.8;\\">\\n<p>এই মর্মে প্রত্যয়ন করা যাইতেছে যে, <b>{{person_name}}</b>, পিতা: {{father_name}}, মাতা: {{mother_name}}, ঠিকানা: {{address}} — তিনি আমার পরিচিত একজন সৎ ও ভদ্র ব্যক্তি।</p>\\n<p>এই প্রত্যয়নপত্রটি {{purpose}} কাজে ব্যবহারের জন্য প্রদান করা হইল।</p>\\n<p style=\\"margin-top:40px;text-align:right;\\">{{issuer_name}}<br>{{issuer_title}}</p></div>", "fields": [{"key": "person_name", "label_en": "Person''s name", "label_bn": "ব্যক্তির নাম", "type": "text", "required": true}, {"key": "father_name", "label_en": "Father''s name", "label_bn": "পিতার নাম", "type": "text", "required": true}, {"key": "mother_name", "label_en": "Mother''s name", "label_bn": "মাতার নাম", "type": "text", "required": true}, {"key": "address", "label_en": "Address", "label_bn": "ঠিকানা", "type": "text", "required": true}, {"key": "purpose", "label_en": "Purpose", "label_bn": "উদ্দেশ্য", "type": "text", "required": true}, {"key": "issue_date", "label_en": "Issue date", "label_bn": "ইস্যুর তারিখ", "type": "date", "required": true}, {"key": "issuer_name", "label_en": "Issuer name", "label_bn": "ইস্যুকারীর নাম", "type": "text", "required": true}, {"key": "issuer_title", "label_en": "Issuer title", "label_bn": "ইস্যুকারীর পদবি", "type": "text", "required": true}]}', 1, 1)
ON DUPLICATE KEY UPDATE
    name_en = VALUES(name_en), name_bn = VALUES(name_bn),
    layout_data = VALUES(layout_data), category_id = VALUES(category_id),
    is_system = VALUES(is_system), is_active = VALUES(is_active);

-- ====================== Part C — duplicate-payment flag (ex-005, M5) =====================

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

-- ================== Part D — deletion notice + link tools (ex-006, M6) ===================

-- 006 (was: admin deletion + link tools, M6). Converted to guarded DDL
-- on merge (2026-12-04) so the whole seed.sql is safe to re-run: each
-- column / index is added only if INFORMATION_SCHEMA shows it missing.
--   1. shops.delete_notice_at / delete_scheduled_at / delete_reason (D14:
--      7-day deletion notice, FR-ADMIN-02).
--   2. tools.link_open_mode (FR-ADMIN-10: frame | new_tab).
--   3. New settings keys (SMTP password deliberately NOT here — .env only).
SET NAMES utf8mb4;

SET @col_exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'shops' AND COLUMN_NAME = 'delete_notice_at');
SET @ddl := IF(@col_exists = 0, 'ALTER TABLE shops ADD COLUMN delete_notice_at DATETIME NULL COMMENT ''When the deletion notice was sent (D14)''', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'shops' AND COLUMN_NAME = 'delete_scheduled_at');
SET @ddl := IF(@col_exists = 0, 'ALTER TABLE shops ADD COLUMN delete_scheduled_at DATETIME NULL COMMENT ''Earliest date the shop may be deleted (notice + delete_notice_days)''', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'shops' AND COLUMN_NAME = 'delete_reason');
SET @ddl := IF(@col_exists = 0, 'ALTER TABLE shops ADD COLUMN delete_reason TEXT NULL COMMENT ''Reason given with the deletion notice (FR-ADMIN-02)''', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @idx_exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'shops' AND INDEX_NAME = 'idx_shops_delete_scheduled');
SET @ddl := IF(@idx_exists = 0, 'ALTER TABLE shops ADD KEY idx_shops_delete_scheduled (delete_scheduled_at)', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tools' AND COLUMN_NAME = 'link_open_mode');
SET @ddl := IF(@col_exists = 0, 'ALTER TABLE tools ADD COLUMN link_open_mode VARCHAR(20) NOT NULL DEFAULT ''new_tab'' COMMENT ''frame | new_tab — how a link tool opens (FR-ADMIN-10)''', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT INTO settings (`key`, `value`, `group`) VALUES
('site_logo', '', 'general'),
('landing_subheadline_en', '', 'content'),
('landing_subheadline_bn', '', 'content'),
('gov_signature_kb_target', '50', 'tools'),
('renew_early_from_current_expiry', '1', 'trial')
ON DUPLICATE KEY UPDATE `group` = VALUES(`group`);

-- ==================== Part E — per-shop recent sizes (ex-007, M4) =======================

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

-- ====================== Part F — PDF tool routes fix (ex-008, M7) ========================

SET NAMES utf8mb4;

UPDATE tools SET route = 'shop/tools/pdf'
WHERE `key` IN ('pdf_merge', 'pdf_split', 'pdf_reorder', 'pdf_compress',
                'pdf_to_image', 'pdf_to_text', 'pdf_pagenum')
  AND route <> 'shop/tools/pdf';

