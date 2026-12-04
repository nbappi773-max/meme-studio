<?php
/**
 * Profile / Settings page (PRD §7.7, FR-PROFILE-01–04).
 * Theme picker: System / Light / Dark — applies instantly via theme.js
 * (no reload), saves via AJAX to users.theme_preference + localStorage.
 * $shop, $days_remaining, $is_trial, $is_locked come from the controller.
 */
?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('profile.title')) ?></h1>

<?php if (!empty($shop)): ?>
<section class="card mb-6 p-5" aria-labelledby="trial-heading">
    <h2 id="trial-heading" class="mb-2 text-lg font-semibold"><?= esc(t('profile.trial_title')) ?></h2>
    <p class="text-sm"><strong><?= esc($shop['name']) ?></strong> · <?= esc($shop['status']) ?></p>
    <?php if (!empty($is_trial)): ?>
        <p class="mt-1 text-sm"><?= esc($days_remaining === 1 ? t('trial.days_remaining_one') : t('trial.days_remaining', ['days' => $days_remaining])) ?></p>
    <?php elseif (!empty($is_locked)): ?>
        <p class="mt-1 text-sm font-semibold"><?= esc(t('trial.locked_title')) ?></p>
        <a class="btn-primary mt-3 inline-block" href="<?= esc(url('locked')) ?>"><?= esc(t('trial.renew_button')) ?></a>
    <?php else: ?>
        <p class="mt-1 text-sm"><?= esc(t('trial.subscription_active', ['date' => format_date($shop['subscription_expires_at'] ?? null, 'd M Y')])) ?></p>
    <?php endif; ?>
</section>
<?php endif; ?>

<section class="card mb-6 p-5" aria-labelledby="appearance-heading">
    <h2 id="appearance-heading" class="mb-2 text-lg font-semibold"><?= esc(t('profile.appearance')) ?></h2>
    <div class="mb-4">
        <span class="form-label"><?= esc(t('profile.theme_label')) ?></span>
        <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="<?= esc(t('profile.theme_label')) ?>">
            <?php foreach (['system' => 'profile.theme_system', 'light' => 'profile.theme_light', 'dark' => 'profile.theme_dark'] as $value => $labelKey): ?>
                <button type="button" class="theme-option<?= ($user['theme_preference'] ?? 'system') === $value ? ' theme-option-active' : '' ?>"
                        data-theme-option="<?= esc($value) ?>" data-csrf="<?= esc(csrf_token()) ?>" data-save-url="<?= esc(url('profile/theme')) ?>"
                        role="radio" aria-checked="<?= ($user['theme_preference'] ?? 'system') === $value ? 'true' : 'false' ?>">
                    <?php if ($value === 'system'): ?><?= icon('lucide', 'monitor', 20) ?><?php elseif ($value === 'light'): ?><?= icon('lucide', 'sun', 20) ?><?php else: ?><?= icon('lucide', 'moon', 20) ?><?php endif; ?>
                    <?= esc(t($labelKey)) ?>
                </button>
            <?php endforeach; ?>
        </div>
        <p class="mt-2 text-xs opacity-70"><?= esc(t('profile.theme_system_hint')) ?></p>
        <p class="theme-saved-note mt-1 hidden text-xs" data-theme-saved-note><?= esc(t('profile.theme_saved')) ?></p>
    </div>
    <form method="post" action="<?= esc(url('profile/language')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="redirect" value="profile">
        <label class="form-label" for="language"><?= esc(t('profile.language_label')) ?></label>
        <select id="language" name="language" class="form-input max-w-xs" onchange="this.form.submit()">
            <option value="bn"<?= current_locale() === 'bn' ? ' selected' : '' ?>>বাংলা</option>
            <option value="en"<?= current_locale() === 'en' ? ' selected' : '' ?>>English</option>
        </select>
    </form>
</section>

<section class="card mb-6 p-5" aria-labelledby="account-heading">
    <h2 id="account-heading" class="mb-4 text-lg font-semibold"><?= esc(t('profile.account')) ?></h2>
    <form method="post" action="<?= esc(url('profile')) ?>" class="flex flex-col gap-4" novalidate>
        <?= csrf_field() ?>
        <div>
            <label class="form-label" for="name"><?= esc(t('auth.name')) ?> *</label>
            <input class="form-input" id="name" name="name" type="text" required maxlength="150" value="<?= old('name', $user['name'] ?? '') ?>">
            <?php if (!empty($errors['name'])): ?><p class="form-error"><?= esc($errors['name']) ?></p><?php endif; ?>
        </div>
        <div>
            <label class="form-label" for="mobile"><?= esc(t('auth.mobile')) ?> *</label>
            <input class="form-input" id="mobile" name="mobile" type="tel" required maxlength="30" value="<?= old('mobile', $user['mobile'] ?? '') ?>">
            <?php if (!empty($errors['mobile'])): ?><p class="form-error"><?= esc($errors['mobile']) ?></p><?php endif; ?>
        </div>
        <div>
            <label class="form-label" for="email"><?= esc(t('auth.email')) ?> *</label>
            <input class="form-input" id="email" name="email" type="email" required maxlength="255" value="<?= old('email', $user['email'] ?? '') ?>">
            <?php if (!empty($errors['email'])): ?><p class="form-error"><?= esc($errors['email']) ?></p><?php endif; ?>
        </div>
        <p class="text-sm opacity-70">
            <?= esc(t('profile.role')) ?>: <?= esc($user['role_name'] ?? '') ?> ·
            <?= esc(t('profile.member_since')) ?>: <?= esc(format_date($user['created_at'] ?? null, 'd M Y')) ?>
        </p>
        <button type="submit" class="btn-primary w-fit"><?= esc(t('profile.save')) ?></button>
    </form>
</section>

<section class="card p-5" aria-labelledby="password-heading">
    <h2 id="password-heading" class="mb-4 text-lg font-semibold"><?= esc(t('profile.change_password')) ?></h2>
    <form method="post" action="<?= esc(url('profile/password')) ?>" class="flex flex-col gap-4" novalidate>
        <?= csrf_field() ?>
        <div>
            <label class="form-label" for="current_password"><?= esc(t('auth.password_current')) ?> *</label>
            <input class="form-input" id="current_password" name="current_password" type="password" required autocomplete="current-password">
        </div>
        <div>
            <label class="form-label" for="new_password"><?= esc(t('auth.password_new')) ?> *</label>
            <input class="form-input" id="new_password" name="new_password" type="password" required minlength="8" autocomplete="new-password">
        </div>
        <div>
            <label class="form-label" for="new_password_confirm"><?= esc(t('auth.password_confirm')) ?> *</label>
            <input class="form-input" id="new_password_confirm" name="new_password_confirm" type="password" required minlength="8" autocomplete="new-password">
        </div>
        <button type="submit" class="btn-primary w-fit"><?= esc(t('profile.change_password')) ?></button>
    </form>
</section>
