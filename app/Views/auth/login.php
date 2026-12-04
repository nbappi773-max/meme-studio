<?php /** Login form (FR-SHOP-02): email-or-mobile + remember-me. */ ?>
<h1 class="mb-1 text-2xl font-bold"><?= esc(t('auth.login_title')) ?></h1>
<p class="mb-6 text-sm opacity-70"><?= esc(t('auth.login_subtitle')) ?></p>
<form method="post" action="<?= esc(url('login')) ?>" class="card flex flex-col gap-4 p-6" novalidate>
    <?= csrf_field() ?>
    <div>
        <label class="form-label" for="identifier"><?= esc(t('auth.email')) ?> / <?= esc(t('auth.mobile')) ?> *</label>
        <input class="form-input" id="identifier" name="identifier" type="text" required maxlength="255" autocomplete="username" value="<?= old('identifier') ?>">
        <?php if (!empty($errors['identifier'])): ?><p class="form-error"><?= esc($errors['identifier']) ?></p><?php endif; ?>
    </div>
    <div>
        <label class="form-label" for="password"><?= esc(t('auth.password')) ?> *</label>
        <input class="form-input" id="password" name="password" type="password" required autocomplete="current-password">
    </div>
    <label class="flex items-start gap-2 text-sm">
        <input type="checkbox" name="remember_me" value="1" class="mt-1">
        <span><?= esc(t('auth.remember_me')) ?><br><span class="text-xs opacity-70"><?= esc(t('auth.remember_hint')) ?></span></span>
    </label>
    <button type="submit" class="btn-primary w-full"><?= esc(t('auth.login_button')) ?></button>
    <p class="text-center text-sm"><a class="link" href="<?= esc(url('forgot-password')) ?>"><?= esc(t('auth.forgot_password')) ?></a></p>
    <p class="text-center text-sm"><?= esc(t('auth.no_account')) ?> <a class="link" href="<?= esc(url('register')) ?>"><?= esc(t('nav.register')) ?></a></p>
</form>
