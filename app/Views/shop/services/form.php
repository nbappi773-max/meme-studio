<?php /** Service add/edit form (FR-PRICE-01). $service (null = new), $errors. */ ?>
<h1 class="mb-6 text-2xl font-bold"><?= esc($title) ?></h1>
<form method="post" action="<?= esc(url($service !== null ? 'shop/services/update' : 'shop/services/store')) ?>" class="card flex flex-col gap-4 p-6" novalidate>
    <?= csrf_field() ?>
    <?php if ($service !== null): ?><input type="hidden" name="id" value="<?= (int) $service['id'] ?>"><?php endif; ?>
    <div>
        <label class="form-label" for="name"><?= esc(t('service.name')) ?> *</label>
        <input class="form-input" id="name" name="name" type="text" required maxlength="150" value="<?= old('name', $service['name'] ?? '') ?>">
        <?php if (!empty($errors['name'])): ?><p class="form-error"><?= esc($errors['name']) ?></p><?php endif; ?>
    </div>
    <div>
        <label class="form-label" for="unit"><?= esc(t('service.unit')) ?></label>
        <select class="form-input" id="unit" name="unit">
            <?php foreach (['piece' => 'service.unit_piece', 'page' => 'service.unit_page', 'sheet' => 'service.unit_sheet'] as $value => $label): ?>
                <option value="<?= esc($value) ?>"<?= old('unit', $service['unit'] ?? 'piece') === $value ? ' selected' : '' ?>><?= esc(t($label)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="form-label" for="default_price"><?= esc(t('service.price')) ?> *</label>
        <input class="form-input" id="default_price" name="default_price" type="number" min="0" step="0.01" required value="<?= esc((string) old('default_price', isset($service['default_price']) ? (string) $service['default_price'] : '0')) ?>">
        <?php if (!empty($errors['default_price'])): ?><p class="form-error"><?= esc($errors['default_price']) ?></p><?php endif; ?>
    </div>
    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_active" value="1"<?= (int) ($service['is_active'] ?? 1) === 1 ? ' checked' : '' ?>>
        <span><?= esc(t('service.active')) ?></span>
    </label>
    <div class="flex flex-wrap gap-2">
        <button type="submit" class="btn-primary"><?= esc(t('form.save')) ?></button>
        <a class="btn-secondary" href="<?= esc(url('shop/services')) ?>"><?= esc(t('form.cancel')) ?></a>
    </div>
</form>
