<?php
/**
 * Admin global settings (FR-ADMIN-05, §11, FR-MAIL-01). $tab, $tabs,
 * $settings, $smtp_password_configured, $payment_methods.
 * One form per tab; only whitelisted keys are saved (AdminService::
 * editableSettings). The SMTP password is NEVER a field here — it lives
 * only in .env (MAIL_PASSWORD); this screen shows only whether it is set.
 */
$tabLabels = [
    'general' => 'admin.settings_tab_general',
    'payments' => 'admin.settings_tab_payments',
    'email' => 'admin.settings_tab_email',
    'trial' => 'admin.settings_tab_trial',
    'tools' => 'admin.settings_tab_tools',
    'content' => 'admin.settings_tab_content',
];
$get = static fn (string $key, string $default = ''): string => (string) ($settings[$key] ?? $default);
?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('admin.settings')) ?></h1>

<nav class="mb-6 flex flex-wrap gap-2" aria-label="<?= esc(t('admin.settings')) ?>">
    <?php foreach ($tabs as $tb): ?>
        <a href="<?= esc(url('admin/settings', ['tab' => $tb])) ?>" class="<?= $tb === $tab ? 'btn-primary' : 'btn-secondary' ?> px-3 py-1 text-sm"><?= esc(t($tabLabels[$tb])) ?></a>
    <?php endforeach; ?>
</nav>

<form method="post" action="<?= esc(url('admin/settings/save')) ?>" class="card flex flex-col gap-4 p-5">
    <?= csrf_field() ?>
    <input type="hidden" name="group" value="<?= esc($tab) ?>">

    <?php if ($tab === 'general'): ?>
        <div><label class="form-label" for="site_name"><?= esc(t('admin.site_name')) ?></label><input class="form-input" id="site_name" name="site_name" type="text" maxlength="100" value="<?= esc($get('site_name', 'Meme Studio')) ?>"></div>
        <div><label class="form-label" for="site_logo"><?= esc(t('admin.site_logo')) ?></label><input class="form-input" id="site_logo" name="site_logo" type="text" maxlength="500" value="<?= esc($get('site_logo')) ?>" placeholder="/assets/logo.png"><p class="mt-1 text-xs opacity-70"><?= esc(t('admin.site_logo_hint')) ?></p></div>
        <div><label class="form-label" for="currency"><?= esc(t('admin.currency')) ?></label><input class="form-input max-w-xs" id="currency" name="currency" type="text" maxlength="10" value="<?= esc($get('currency', '৳')) ?>"></div>
        <div><label class="form-label" for="support_whatsapp"><?= esc(t('admin.support_whatsapp')) ?></label><input class="form-input" id="support_whatsapp" name="support_whatsapp" type="text" maxlength="30" value="<?= esc($get('support_whatsapp')) ?>" placeholder="01XXXXXXXXX"></div>
        <div><label class="form-label" for="support_email"><?= esc(t('admin.support_email')) ?></label><input class="form-input" id="support_email" name="support_email" type="email" maxlength="255" value="<?= esc($get('support_email')) ?>"></div>
        <div><label class="form-label" for="remember_days"><?= esc(t('admin.remember_days')) ?></label><input class="form-input max-w-xs" id="remember_days" name="remember_days" type="number" min="1" max="365" value="<?= esc($get('remember_days', '30')) ?>"></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="maintenance_mode" value="1"<?= $get('maintenance_mode') === '1' ? ' checked' : '' ?>> <?= esc(t('admin.maintenance_mode')) ?></label>
        <p class="text-xs opacity-70"><?= esc(t('admin.maintenance_hint')) ?></p>

    <?php elseif ($tab === 'payments'): ?>
        <div><label class="form-label" for="one_year_discount_percent"><?= esc(t('admin.discount_percent')) ?></label><input class="form-input max-w-xs" id="one_year_discount_percent" name="one_year_discount_percent" type="number" min="0" max="100" value="<?= esc($get('one_year_discount_percent', '15')) ?>"><p class="mt-1 text-xs opacity-70"><?= esc(t('admin.discount_hint')) ?></p></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="renew_early_from_current_expiry" value="1"<?= $get('renew_early_from_current_expiry', '1') === '1' ? ' checked' : '' ?>> <?= esc(t('admin.renew_early_label')) ?></label>
        <p class="text-xs opacity-70"><?= esc(t('admin.renew_early_hint')) ?></p>
        <p class="text-sm"><a class="font-semibold underline" href="<?= esc(url('admin/payment-methods')) ?>"><?= esc(t('admin.manage_payment_methods')) ?></a></p>
        <ul class="text-sm">
            <?php foreach ($payment_methods as $m): ?><li><?= esc($m['name']) ?> — <?= (int) $m['is_enabled'] === 1 ? esc(t('admin.enabled')) : esc(t('admin.disabled')) ?> <?= esc($m['receiving_number'] ?? '') !== '' ? '· ' . esc($m['receiving_number']) : '· ' . esc(t('admin.receiving_number_missing')) ?></li><?php endforeach; ?>
        </ul>

    <?php elseif ($tab === 'email'): ?>
        <div><label class="form-label" for="smtp_host"><?= esc(t('admin.smtp_host')) ?></label><input class="form-input" id="smtp_host" name="smtp_host" type="text" maxlength="255" value="<?= esc($get('smtp_host')) ?>"></div>
        <div><label class="form-label" for="smtp_port"><?= esc(t('admin.smtp_port')) ?></label><input class="form-input max-w-xs" id="smtp_port" name="smtp_port" type="number" min="1" max="65535" value="<?= esc($get('smtp_port', '587')) ?>"></div>
        <div>
            <label class="form-label" for="smtp_encryption"><?= esc(t('admin.smtp_encryption')) ?></label>
            <select class="form-input max-w-xs" id="smtp_encryption" name="smtp_encryption">
                <?php foreach (['tls', 'ssl', ''] as $enc): ?><option value="<?= esc($enc) ?>"<?= $get('smtp_encryption', 'tls') === $enc ? ' selected' : '' ?>><?= $enc === '' ? esc(t('admin.smtp_none')) : esc(strtoupper($enc)) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div><label class="form-label" for="smtp_username"><?= esc(t('admin.smtp_username')) ?></label><input class="form-input" id="smtp_username" name="smtp_username" type="text" maxlength="255" value="<?= esc($get('smtp_username')) ?>"></div>
        <div><label class="form-label" for="smtp_from_address"><?= esc(t('admin.smtp_from_address')) ?></label><input class="form-input" id="smtp_from_address" name="smtp_from_address" type="email" maxlength="255" value="<?= esc($get('smtp_from_address')) ?>"></div>
        <div><label class="form-label" for="smtp_from_name"><?= esc(t('admin.smtp_from_name')) ?></label><input class="form-input" id="smtp_from_name" name="smtp_from_name" type="text" maxlength="100" value="<?= esc($get('smtp_from_name', 'Meme Studio')) ?>"></div>
        <p class="flash <?= $smtp_password_configured ? 'flash-success' : 'flash-warning' ?>" role="status"><?= esc($smtp_password_configured ? t('admin.smtp_password_set') : t('admin.smtp_password_missing')) ?></p>
        <p class="text-sm"><a class="font-semibold underline" href="<?= esc(url('admin/reports/mail-logs')) ?>"><?= esc(t('admin.view_mail_logs')) ?></a></p>

    <?php elseif ($tab === 'trial'): ?>
        <div><label class="form-label" for="trial_days"><?= esc(t('admin.trial_days')) ?></label><input class="form-input max-w-xs" id="trial_days" name="trial_days" type="number" min="1" max="365" value="<?= esc($get('trial_days', '7')) ?>"><p class="mt-1 text-xs opacity-70"><?= esc(t('admin.trial_days_hint')) ?></p></div>
        <div><label class="form-label" for="trial_uses_per_feature"><?= esc(t('admin.trial_uses_per_feature')) ?></label><input class="form-input max-w-xs" id="trial_uses_per_feature" name="trial_uses_per_feature" type="number" min="0" max="1000" value="<?= esc($get('trial_uses_per_feature', '15')) ?>"></div>
        <div>
            <label class="form-label" for="trial_feature_set"><?= esc(t('admin.trial_feature_set')) ?></label>
            <select class="form-input max-w-xs" id="trial_feature_set" name="trial_feature_set">
                <?php foreach (['starter', 'pro', 'business'] as $set): ?><option value="<?= esc($set) ?>"<?= $get('trial_feature_set', 'pro') === $set ? ' selected' : '' ?>><?= esc(ucfirst($set)) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div><label class="form-label" for="delete_notice_days"><?= esc(t('admin.delete_notice_days')) ?></label><input class="form-input max-w-xs" id="delete_notice_days" name="delete_notice_days" type="number" min="1" max="90" value="<?= esc($get('delete_notice_days', '7')) ?>"><p class="mt-1 text-xs opacity-70"><?= esc(t('admin.delete_notice_hint')) ?></p></div>

    <?php elseif ($tab === 'tools'): ?>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="form-label" for="gov_photo_width"><?= esc(t('admin.gov_photo_width')) ?></label><input class="form-input" id="gov_photo_width" name="gov_photo_width" type="number" min="1" value="<?= esc($get('gov_photo_width', '300')) ?>"></div>
            <div><label class="form-label" for="gov_photo_height"><?= esc(t('admin.gov_photo_height')) ?></label><input class="form-input" id="gov_photo_height" name="gov_photo_height" type="number" min="1" value="<?= esc($get('gov_photo_height', '300')) ?>"></div>
            <div><label class="form-label" for="gov_signature_width"><?= esc(t('admin.gov_signature_width')) ?></label><input class="form-input" id="gov_signature_width" name="gov_signature_width" type="number" min="1" value="<?= esc($get('gov_signature_width', '300')) ?>"></div>
            <div><label class="form-label" for="gov_signature_height"><?= esc(t('admin.gov_signature_height')) ?></label><input class="form-input" id="gov_signature_height" name="gov_signature_height" type="number" min="1" value="<?= esc($get('gov_signature_height', '80')) ?>"></div>
            <div><label class="form-label" for="gov_photo_kb_target"><?= esc(t('admin.gov_photo_kb_target')) ?></label><input class="form-input" id="gov_photo_kb_target" name="gov_photo_kb_target" type="number" min="1" value="<?= esc($get('gov_photo_kb_target', '100')) ?>"></div>
            <div><label class="form-label" for="gov_signature_kb_target"><?= esc(t('admin.gov_signature_kb_target')) ?></label><input class="form-input" id="gov_signature_kb_target" name="gov_signature_kb_target" type="number" min="1" value="<?= esc($get('gov_signature_kb_target', '50')) ?>"></div>
            <div><label class="form-label" for="max_bulk_files"><?= esc(t('admin.max_bulk_files')) ?></label><input class="form-input" id="max_bulk_files" name="max_bulk_files" type="number" min="1" value="<?= esc($get('max_bulk_files', '50')) ?>"></div>
            <div><label class="form-label" for="max_image_mb"><?= esc(t('admin.max_image_mb')) ?></label><input class="form-input" id="max_image_mb" name="max_image_mb" type="number" min="1" value="<?= esc($get('max_image_mb', '10')) ?>"></div>
            <div><label class="form-label" for="max_pdf_mb"><?= esc(t('admin.max_pdf_mb')) ?></label><input class="form-input" id="max_pdf_mb" name="max_pdf_mb" type="number" min="1" value="<?= esc($get('max_pdf_mb', '25')) ?>"></div>
            <div><label class="form-label" for="max_pdf_pages"><?= esc(t('admin.max_pdf_pages')) ?></label><input class="form-input" id="max_pdf_pages" name="max_pdf_pages" type="number" min="1" value="<?= esc($get('max_pdf_pages', '200')) ?>"></div>
        </div>

    <?php elseif ($tab === 'content'): ?>
        <div><label class="form-label" for="landing_headline_en"><?= esc(t('admin.landing_headline_en')) ?></label><input class="form-input" id="landing_headline_en" name="landing_headline_en" type="text" maxlength="255" value="<?= esc($get('landing_headline_en')) ?>"></div>
        <div><label class="form-label" for="landing_headline_bn"><?= esc(t('admin.landing_headline_bn')) ?></label><input class="form-input" id="landing_headline_bn" name="landing_headline_bn" type="text" maxlength="255" value="<?= esc($get('landing_headline_bn')) ?>"></div>
        <div><label class="form-label" for="landing_subheadline_en"><?= esc(t('admin.landing_subheadline_en')) ?></label><textarea class="form-input" id="landing_subheadline_en" name="landing_subheadline_en" rows="2"><?= esc($get('landing_subheadline_en')) ?></textarea></div>
        <div><label class="form-label" for="landing_subheadline_bn"><?= esc(t('admin.landing_subheadline_bn')) ?></label><textarea class="form-input" id="landing_subheadline_bn" name="landing_subheadline_bn" rows="2"><?= esc($get('landing_subheadline_bn')) ?></textarea></div>
    <?php endif; ?>

    <div><button type="submit" class="btn-primary"><?= esc(t('form.save')) ?></button></div>
</form>
