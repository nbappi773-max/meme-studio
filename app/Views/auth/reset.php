<?php /** Reset-password form (FR-SHOP-02). $token from the controller. */ ?>
<h1 class="mb-1 text-2xl font-bold"><?= esc(t('auth.reset_title')) ?></h1>
<p class="mb-6 text-sm opacity-70"><?= esc(t('auth.forgot_subtitle')) ?></p>
<form method="post" action="<?= esc(url('reset-password')) ?>" class="card flex flex-col gap-4 p-6" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= esc($token ?? '') ?>">
    <div>
        <label class="form-label" for="password"><?= esc(t('auth.password_new')) ?> *</label>
        <input class="form-input" id="password" name="password" type="password" required minlength="8" autocomplete="new-password">
        <?php if (!empty($errors['password'])): ?><p class="form-error"><?= esc($errors['password']) ?></p><?php endif; ?>
    </div>
    <div>
        <label class="form-label" for="password_confirm"><?= esc(t('auth.password_confirm')) ?> *</label>
        <input class="form-input" id="password_confirm" name="password_confirm" type="password" required minlength="8" autocomplete="new-password">
    </div>
    <button type="submit" class="btn-primary w-full"><?= esc(t('auth.reset_button')) ?></button>
</form>
