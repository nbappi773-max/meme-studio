<?php
/**
 * Admin template form (FR-TPL-01). $template (null = create), $categories.
 * layout_data is JSON (the template layout/fields definition) — it must
 * be valid JSON; the shop side renders it read-only from the library.
 */
$isEdit = $template !== null;
?>
<h1 class="mb-6 text-2xl font-bold"><?= esc($isEdit ? $template['name_en'] : t('admin.template_create')) ?></h1>

<form method="post" action="<?= esc(url($isEdit ? 'admin/templates/edit' : 'admin/templates/create')) ?>" class="card flex flex-col gap-4 p-5">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $template['id'] ?>"><?php endif; ?>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label class="form-label" for="name_en"><?= esc(t('admin.name_en')) ?> *</label>
            <input class="form-input" id="name_en" name="name_en" type="text" required maxlength="200" value="<?= esc($template['name_en'] ?? '') ?>">
        </div>
        <div>
            <label class="form-label" for="name_bn"><?= esc(t('admin.name_bn')) ?> *</label>
            <input class="form-input" id="name_bn" name="name_bn" type="text" required maxlength="200" value="<?= esc($template['name_bn'] ?? '') ?>">
        </div>
        <div>
            <label class="form-label" for="category_id"><?= esc(t('admin.category')) ?> *</label>
            <select class="form-input" id="category_id" name="category_id" required>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"<?= $isEdit && (int) $template['category_id'] === (int) $c['id'] ? ' selected' : '' ?>><?= esc($c['name_en']) ?> / <?= esc($c['name_bn']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex items-end">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1"<?= !$isEdit || (int) $template['is_active'] === 1 ? ' checked' : '' ?>> <?= esc(t('admin.active')) ?></label>
        </div>
    </div>

    <div>
        <label class="form-label" for="layout_data"><?= esc(t('admin.layout_data')) ?></label>
        <textarea class="form-input font-mono text-sm" id="layout_data" name="layout_data" rows="8" placeholder='{"fields": []}'><?= esc($template['layout_data'] ?? '') ?></textarea>
        <p class="mt-1 text-xs opacity-70"><?= esc(t('admin.layout_data_hint')) ?></p>
    </div>

    <div class="flex gap-3">
        <button type="submit" class="btn-primary"><?= esc(t('form.save')) ?></button>
        <a class="btn-ghost underline" href="<?= esc(url('admin/templates')) ?>"><?= esc(t('form.cancel')) ?></a>
    </div>
</form>
