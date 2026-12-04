<?php /** Register form (FR-SHOP-01). $errors + old input from the controller. */ ?>
<h1 class="mb-1 text-2xl font-bold"><?= esc(t('auth.register_title')) ?></h1>
<p class="mb-6 text-sm opacity-70"><?= esc(t('auth.register_subtitle')) ?></p>
<form method="post" action="<?= esc(url('register')) ?>" class="card flex flex-col gap-4 p-6" novalidate>
    <?= csrf_field() ?>
    <div>
        <label class="form-label" for="shop_name"><?= esc(t('auth.shop_name')) ?> *</label>
        <input class="form-input" id="shop_name" name="shop_name" type="text" required maxlength="200" value="<?= old('shop_name') ?>">
        <?php if (!empty($errors['shop_name'])): ?><p class="form-error"><?= esc($errors['shop_name']) ?></p><?php endif; ?>
    </div>
    <div>
        <label class="form-label" for="owner_name"><?= esc(t('auth.owner_name')) ?> *</label>
        <input class="form-input" id="owner_name" name="owner_name" type="text" required maxlength="150" value="<?= old('owner_name') ?>">
        <?php if (!empty($errors['owner_name'])): ?><p class="form-error"><?= esc($errors['owner_name']) ?></p><?php endif; ?>
    </div>
    <div>
        <label class="form-label" for="mobile"><?= esc(t('auth.mobile')) ?> *</label>
        <input class="form-input" id="mobile" name="mobile" type="tel" required maxlength="30" placeholder="01XXXXXXXXX" value="<?= old('mobile') ?>">
        <?php if (!empty($errors['mobile'])): ?><p class="form-error"><?= esc($errors['mobile']) ?></p><?php endif; ?>
    </div>
    <div>
        <label class="form-label" for="email"><?= esc(t('auth.email')) ?> *</label>
        <input class="form-input" id="email" name="email" type="email" required maxlength="255" value="<?= old('email') ?>">
        <?php if (!empty($errors['email'])): ?><p class="form-error"><?= esc($errors['email']) ?></p><?php endif; ?>
    </div>
    <div>
        <label class="form-label" for="password"><?= esc(t('auth.password')) ?> *</label>
        <input class="form-input" id="password" name="password" type="password" required minlength="8" autocomplete="new-password">
        <?php if (!empty($errors['password'])): ?><p class="form-error"><?= esc($errors['password']) ?></p><?php endif; ?>
    </div>
    <div>
        <label class="form-label" for="password_confirm"><?= esc(t('auth.password_confirm')) ?> *</label>
        <input class="form-input" id="password_confirm" name="password_confirm" type="password" required minlength="8" autocomplete="new-password">
        <?php if (!empty($errors['password_confirm'])): ?><p class="form-error"><?= esc($errors['password_confirm']) ?></p><?php endif; ?>
    </div>
    <button type="submit" class="btn-primary w-full"><?= esc(t('auth.register_button')) ?></button>
    <p class="text-center text-sm"><?= esc(t('auth.have_account')) ?> <a class="link" href="<?= esc(url('login')) ?>"><?= esc(t('nav.login')) ?></a></p>
</form>
