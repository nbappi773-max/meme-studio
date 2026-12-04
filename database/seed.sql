-- ============================================================================
-- Meme Studio — seed data (M1). Import AFTER schema.sql.
-- Roles + permissions (PRD §6.2), plans (§10.1, D3/D15), payment methods
-- (§10.4 — receiving numbers EMPTY, Admin must fill them), settings (§11),
-- tools registry (§9.2 — all 20 ARCH §7 keys), template categories (§8.14).
-- NO templates are seeded here (M3 seeds system templates). NO users and NO
-- default admin password are seeded anywhere — run php scripts/create_admin.php.
-- 1-year prices = 2 x 6-month price minus 15% (D3), computed and stored.
-- ============================================================================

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
-- PdfToolsController); the seed used to point each at its own
-- shop/tools/pdf-* route, which never existed, so the tools-home links
-- 404'd. Existing installs get the same fix from migration 008.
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
