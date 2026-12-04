<?php /** Forgot-password form (FR-SHOP-02). */ ?>
<h1 class="mb-1 text-2xl font-bold"><?= esc(t('auth.forgot_title')) ?></h1>
<p class="mb-6 text-sm opacity-70"><?= esc(t('auth.forgot_subtitle')) ?></p>
<form method="post" action="<?= esc(url('forgot-password')) ?>" class="card flex flex-col gap-4 p-6" novalidate>
    <?= csrf_field() ?>
    <div>
        <label class="form-label" for="email"><?= esc(t('auth.email')) ?> *</label>
        <input class="form-input" id="email" name="email" type="email" required maxlength="255" autocomplete="email">
    </div>
    <button type="submit" class="btn-primary w-full"><?= esc(t('auth.forgot_button')) ?></button>
    <p class="text-center text-sm"><a class="link" href="<?= esc(url('login')) ?>"><?= esc(t('nav.back')) ?></a></p>
</form>
