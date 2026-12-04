<?php
/**
 * Admin plan form (FR-ADMIN-03, D3). $plan (null = create), $discount.
 * 0 = unlimited for jobs/customers per month; leave the 1-year price
 * blank to compute it as 2 x 6-month minus the discount.
 */
$isEdit = $plan !== null;
$features = $isEdit ? (json_decode((string) ($plan['features'] ?? '{}'), true) ?: []) : ['pdf_suite' => false, 'bijoy' => true, 'bulk' => false, 'ocr' => true, 'templates' => true];
?>
<h1 class="mb-6 text-2xl font-bold"><?= esc($isEdit ? $plan['name_en'] : t('admin.plan_create')) ?></h1>

<form method="post" action="<?= esc(url($isEdit ? 'admin/plans/edit' : 'admin/plans/create')) ?>" class="card flex flex-col gap-4 p-5">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $plan['id'] ?>"><?php endif; ?>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label class="form-label" for="name_en"><?= esc(t('admin.name_en')) ?> *</label>
            <input class="form-input" id="name_en" name="name_en" type="text" required maxlength="100" value="<?= esc($plan['name_en'] ?? '') ?>">
        </div>
        <div>
            <label class="form-label" for="name_bn"><?= esc(t('admin.name_bn')) ?> *</label>
            <input class="form-input" id="name_bn" name="name_bn" type="text" required maxlength="100" value="<?= esc($plan['name_bn'] ?? '') ?>">
        </div>
        <div>
            <label class="form-label" for="slug"><?= esc(t('admin.slug')) ?> *</label>
            <input class="form-input" id="slug" name="slug" type="text" required maxlength="50" pattern="[a-z0-9][a-z0-9_-]{1,49}" value="<?= esc($plan['slug'] ?? '') ?>"<?= $isEdit ? ' disabled' : '' ?>>
            <?php if ($isEdit): ?><p class="mt-1 text-xs opacity-70"><?= esc(t('admin.slug_locked')) ?></p><?php endif; ?>
        </div>
        <div>
            <label class="form-label" for="support_level"><?= esc(t('admin.support_level')) ?></label>
            <input class="form-input" id="support_level" name="support_level" type="text" maxlength="50" value="<?= esc($plan['support_level'] ?? 'standard') ?>">
        </div>
        <div>
            <label class="form-label" for="price_6mo"><?= esc(t('admin.price_6mo')) ?> *</label>
            <input class="form-input" id="price_6mo" name="price_6mo" type="number" step="0.01" min="0" required value="<?= esc((string) ($plan['price_6mo'] ?? '')) ?>">
        </div>
        <div>
            <label class="form-label" for="price_1yr"><?= esc(t('admin.price_1yr')) ?></label>
            <input class="form-input" id="price_1yr" name="price_1yr" type="number" step="0.01" min="0" value="<?= esc((string) ($plan['price_1yr'] ?? '')) ?>">
            <p class="mt-1 text-xs opacity-70"><?= esc(t('admin.price_1yr_hint', ['discount' => $discount])) ?></p>
        </div>
        <div>
            <label class="form-label" for="discount_percent"><?= esc(t('admin.discount_percent')) ?></label>
            <input class="form-input" id="discount_percent" name="discount_percent" type="number" min="0" max="100" value="<?= (int) ($plan['discount_percent'] ?? $discount) ?>">
        </div>
        <div>
            <label class="form-label" for="display_order"><?= esc(t('admin.display_order')) ?></label>
            <input class="form-input" id="display_order" name="display_order" type="number" min="0" value="<?= (int) ($plan['display_order'] ?? 0) ?>">
        </div>
    </div>

    <fieldset>
        <legend class="mb-2 font-semibold"><?= esc(t('admin.limits')) ?></legend>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="form-label" for="max_staff"><?= esc(t('admin.max_staff')) ?></label><input class="form-input" id="max_staff" name="max_staff" type="number" min="1" value="<?= (int) ($plan['max_staff'] ?? 1) ?>"></div>
            <div><label class="form-label" for="max_storage_gb"><?= esc(t('admin.max_storage_gb')) ?></label><input class="form-input" id="max_storage_gb" name="max_storage_gb" type="number" step="0.01" min="0" value="<?= esc((string) ($plan['max_storage_gb'] ?? 1)) ?>"></div>
            <div><label class="form-label" for="max_jobs_per_month"><?= esc(t('admin.max_jobs_per_month')) ?></label><input class="form-input" id="max_jobs_per_month" name="max_jobs_per_month" type="number" min="0" value="<?= (int) ($plan['max_jobs_per_month'] ?? 0) ?>"><p class="mt-1 text-xs opacity-70"><?= esc(t('admin.zero_unlimited')) ?></p></div>
            <div><label class="form-label" for="max_customers"><?= esc(t('admin.max_customers')) ?></label><input class="form-input" id="max_customers" name="max_customers" type="number" min="0" value="<?= (int) ($plan['max_customers'] ?? 0) ?>"><p class="mt-1 text-xs opacity-70"><?= esc(t('admin.zero_unlimited')) ?></p></div>
        </div>
    </fieldset>

    <fieldset>
        <legend class="mb-2 font-semibold"><?= esc(t('admin.features')) ?></legend>
        <div class="flex flex-wrap gap-4 text-sm">
            <?php foreach (['pdf_suite' => 'admin.feature_pdf_suite', 'bijoy' => 'admin.feature_bijoy', 'bulk' => 'admin.feature_bulk', 'ocr' => 'admin.feature_ocr', 'templates' => 'admin.feature_templates'] as $key => $label): ?>
                <label class="flex items-center gap-2"><input type="checkbox" name="feature_<?= esc($key) ?>" value="1"<?= !empty($features[$key]) ? ' checked' : '' ?>> <?= esc(t($label)) ?></label>
            <?php endforeach; ?>
        </div>
    </fieldset>

    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1"<?= !$isEdit || (int) $plan['is_active'] === 1 ? ' checked' : '' ?>> <?= esc(t('admin.active')) ?></label>

    <div class="flex gap-3">
        <button type="submit" class="btn-primary"><?= esc(t('form.save')) ?></button>
        <a class="btn-ghost underline" href="<?= esc(url('admin/plans')) ?>"><?= esc(t('form.cancel')) ?></a>
    </div>
</form>
