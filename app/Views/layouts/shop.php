<?php
/**
 * Meme Studio — shop panel layout (M1). Sidebar + header, lang switcher,
 * theme switcher hook, trial banner, locked banner slot, flash messages.
 * M2 fills the nav links (dashboard/customers/jobs/tools) — the links below
 * point at routes M2/M3 own; until then they land on the 404 page, which is
 * honest about the milestone boundary (see README).
 * M7: Dashboard/logo links fixed to shop/dashboard (they pointed at
 * profile since M1); Billing + Shop settings links added — every nav link
 * was audited against app/routes/*.php and resolves to a real route.
 */
$themePref = $user['theme_preference'] ?? $_SESSION['theme_preference'] ?? 'system';
$shop = $user !== null && !empty($user['shop_id']) ? TrialGuard::shopForUser($user) : null;
$isLocked = $shop !== null && TrialGuard::isLocked($user);
$daysLeft = $shop !== null ? TrialGuard::daysRemaining($shop) : 0;
$isTrial = $shop !== null && TrialGuard::isOnTrial($shop);
?><!DOCTYPE html>
<html lang="<?= esc(current_locale()) ?>" data-theme-pref="<?= esc($themePref) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= esc(csrf_token()) ?>">
<title><?= esc($title ?? t('app.name')) ?> — <?= esc(t('app.name')) ?></title>
<script src="<?= esc(asset('js/theme.js')) ?>"></script>
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config = { darkMode: 'class', theme: { extend: { colors: { ink: '#16110E', royal: '#244BB5', ember: '#F28B45', cream: '#F7F3EC' } } } };</script>
<link rel="stylesheet" href="<?= esc(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= esc(asset('vendor/fontawesome/css/all.min.css')) ?>">
</head>
<body class="min-h-screen">
<div class="flex min-h-screen">
    <aside class="sidebar hidden w-64 shrink-0 flex-col p-4 md:flex" aria-label="<?= esc(t('nav.shop')) ?>">
        <a href="<?= esc(url('shop/dashboard')) ?>" class="mb-6 flex items-center gap-2 text-xl font-bold">
            <?= icon('lucide', 'camera', 24, t('app.name')) ?><span><?= esc(t('app.name')) ?></span>
        </a>
        <nav class="flex flex-col gap-1 text-sm">
            <a class="nav-link" href="<?= esc(url('shop/dashboard')) ?>"><?= icon('lucide', 'layout-dashboard', 20) ?> <?= esc(t('nav.dashboard')) ?></a>
            <a class="nav-link" href="<?= esc(url('shop/customers')) ?>"><?= icon('lucide', 'users', 20) ?> <?= esc(t('nav.customers')) ?></a>
            <a class="nav-link" href="<?= esc(url('shop/jobs')) ?>"><?= icon('lucide', 'clipboard-list', 20) ?> <?= esc(t('nav.jobs')) ?></a>
            <a class="nav-link" href="<?= esc(url('shop/tools')) ?>"><?= icon('lucide', 'wrench', 20) ?> <?= esc(t('nav.tools')) ?></a>
            <a class="nav-link" href="<?= esc(url('shop/files')) ?>"><?= icon('lucide', 'folder', 20) ?> <?= esc(t('nav.files')) ?></a>
            <a class="nav-link" href="<?= esc(url('shop/reports')) ?>"><?= icon('lucide', 'bar-chart-3', 20) ?> <?= esc(t('nav.reports')) ?></a>
            <a class="nav-link" href="<?= esc(url('shop/billing')) ?>"><?= icon('lucide', 'banknote', 20) ?> <?= esc(t('billing.title')) ?></a>
            <a class="nav-link" href="<?= esc(url('shop/settings')) ?>"><?= icon('lucide', 'settings', 20) ?> <?= esc(t('nav.shop_settings')) ?></a>
            <a class="nav-link" href="<?= esc(url('profile')) ?>"><?= icon('lucide', 'user', 20) ?> <?= esc(t('profile.title')) ?></a>
        </nav>
        <?php if ($shop !== null): ?>
        <div class="mt-auto pt-6 text-xs opacity-70">
            <p class="font-semibold"><?= esc($shop['name']) ?></p>
            <?php if ($isTrial): ?><p><?= esc(t('trial.days_remaining', ['days' => $daysLeft])) ?></p><?php endif; ?>
            <?php if ($isLocked): ?><p class="font-semibold text-[var(--accent)]"><?= esc(t('trial.locked_title')) ?></p><?php endif; ?>
        </div>
        <?php endif; ?>
    </aside>
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="app-header flex flex-wrap items-center gap-3 px-4 py-3">
            <a href="<?= esc(url('shop/dashboard')) ?>" class="font-bold md:hidden"><?= esc(t('app.name')) ?></a>
            <div class="ml-auto flex items-center gap-2">
                <form method="post" action="<?= esc(url('profile/language')) ?>" class="flex items-center gap-1">
                    <?= csrf_field() ?>
                    <input type="hidden" name="redirect" value="<?= esc($_GET['route'] ?? 'profile') ?>">
                    <label class="sr-only" for="lang-switch"><?= esc(t('nav.language')) ?></label>
                    <select id="lang-switch" name="language" onchange="this.form.submit()" class="input-compact">
                        <option value="bn"<?= current_locale() === 'bn' ? ' selected' : '' ?>>বাংলা</option>
                        <option value="en"<?= current_locale() === 'en' ? ' selected' : '' ?>>English</option>
                    </select>
                </form>
                <label class="sr-only" for="theme-switch"><?= esc(t('nav.theme')) ?></label>
                <select id="theme-switch" class="input-compact" data-theme-switcher data-csrf="<?= esc(csrf_token()) ?>" data-save-url="<?= esc(url('profile/theme')) ?>">
                    <option value="system"<?= $themePref === 'system' ? ' selected' : '' ?>><?= esc(t('profile.theme_system')) ?></option>
                    <option value="light"<?= $themePref === 'light' ? ' selected' : '' ?>><?= esc(t('profile.theme_light')) ?></option>
                    <option value="dark"<?= $themePref === 'dark' ? ' selected' : '' ?>><?= esc(t('profile.theme_dark')) ?></option>
                </select>
                <form method="post" action="<?= esc(url('logout')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-ghost" aria-label="<?= esc(t('nav.logout')) ?>"><?= icon('lucide', 'log-out', 20, t('nav.logout')) ?></button>
                </form>
            </div>
        </header>
        <?php if ($isLocked): ?>
            <div class="locked-banner" role="alert">
                <?= icon('lucide', 'lock', 20) ?> <?= esc(t('trial.locked_message')) ?>
                <a class="underline" href="<?= esc(url('locked')) ?>"><?= esc(t('trial.renew_button')) ?></a>
            </div>
        <?php elseif ($isTrial && $daysLeft <= 2): ?>
            <div class="trial-banner" role="status">
                <?= icon('lucide', 'clock', 20) ?> <?= esc(t('trial.ending_soon', ['days' => $daysLeft])) ?>
            </div>
        <?php endif; ?>
        <main class="mx-auto w-full max-w-5xl flex-1 px-4 py-6">
            <?php foreach ($flashes as $flash): ?>
                <div role="alert" class="flash flash-<?= esc($flash['type']) ?>"><?= esc($flash['message']) ?></div>
            <?php endforeach; ?>
            <?php require $viewFile; ?>
        </main>
    </div>
</div>
<script src="<?= esc(asset('vendor/lucide/lucide.min.js')) ?>"></script>
<script src="<?= esc(asset('js/app.js')) ?>"></script>
</body>
</html>
