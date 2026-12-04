<?php /** Shop settings (PRD §7.7): shop name, logo, address, phone. $shop, $errors, $is_locked. */ ?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('settings.shop_title')) ?></h1>
<form method="post" action="<?= esc(url('shop/settings')) ?>" enctype="multipart/form-data" class="card flex flex-col gap-4 p-6" novalidate>
    <?= csrf_field() ?>
    <div>
        <label class="form-label" for="name"><?= esc(t('settings.shop_name')) ?> *</label>
        <input class="form-input" id="name" name="name" type="text" required maxlength="200" value="<?= old('name', $shop['name'] ?? '') ?>"<?= $is_locked ? ' disabled' : '' ?>>
        <?php if (!empty($errors['name'])): ?><p class="form-error"><?= esc($errors['name']) ?></p><?php endif; ?>
    </div>
    <div>
        <label class="form-label" for="phone"><?= esc(t('settings.phone')) ?></label>
        <input class="form-input" id="phone" name="phone" type="tel" maxlength="30" value="<?= old('phone', $shop['phone'] ?? '') ?>"<?= $is_locked ? ' disabled' : '' ?>>
        <?php if (!empty($errors['phone'])): ?><p class="form-error"><?= esc($errors['phone']) ?></p><?php endif; ?>
    </div>
    <div>
        <label class="form-label" for="address"><?= esc(t('settings.address')) ?></label>
        <textarea class="form-input" id="address" name="address" rows="2" maxlength="500"<?= $is_locked ? ' disabled' : '' ?>><?= esc($shop['address'] ?? '') ?></textarea>
    </div>
    <div>
        <label class="form-label" for="logo"><?= esc(t('settings.logo')) ?></label>
        <?php if (!empty($shop['logo_path'])): ?><p class="mb-1 text-sm opacity-70"><?= esc(t('settings.current_logo')) ?>: <?= esc(basename((string) $shop['logo_path'])) ?></p><?php endif; ?>
        <input class="form-input" id="logo" name="logo" type="file" accept=".jpg,.jpeg,.png,.webp,.gif"<?= $is_locked ? ' disabled' : '' ?>>
        <p class="mt-1 text-xs opacity-70"><?= esc(t('settings.logo_hint')) ?></p>
        <?php if (!empty($errors['logo'])): ?><p class="form-error"><?= esc($errors['logo']) ?></p><?php endif; ?>
    </div>
    <?php if (!$is_locked): ?>
        <div><button type="submit" class="btn-primary"><?= esc(t('form.save')) ?></button></div>
    <?php else: ?>
        <p class="text-sm opacity-70"><?= esc(t('common.read_only')) ?></p>
    <?php endif; ?>
</form>
