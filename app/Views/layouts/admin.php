<?php
/**
 * Meme Studio — Super Admin panel layout (M1). Same theme/lang/CSRF/flash
 * contract as the shop layout, English-first. M6 fills the nav links
 * (dashboard/shops/plans/payments/tools/settings); until then they land on
 * the 404 page — honest about the milestone boundary (see README).
 */
$themePref = $user['theme_preference'] ?? $_SESSION['theme_preference'] ?? 'system';
?><!DOCTYPE html>
<html lang="<?= esc(current_locale()) ?>" data-theme-pref="<?= esc($themePref) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= esc(csrf_token()) ?>">
<title><?= esc($title ?? t('app.name')) ?> — <?= esc(t('nav.admin')) ?></title>
<script src="<?= esc(asset('js/theme.js')) ?>"></script>
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config = { darkMode: 'class', theme: { extend: { colors: { ink: '#16110E', royal: '#244BB5', ember: '#F28B45', cream: '#F7F3EC' } } } };</script>
<link rel="stylesheet" href="<?= esc(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= esc(asset('vendor/fontawesome/css/all.min.css')) ?>">
</head>
<body class="min-h-screen">
<div class="flex min-h-screen">
    <aside class="sidebar hidden w-64 shrink-0 flex-col p-4 md:flex" aria-label="<?= esc(t('nav.admin')) ?>">
        <a href="<?= esc(url('admin/profile')) ?>" class="mb-6 flex items-center gap-2 text-xl font-bold">
            <?= icon('lucide', 'shield', 24, t('nav.admin')) ?><span><?= esc(t('app.name')) ?> · Admin</span>
        </a>
        <nav class="flex flex-col gap-1 text-sm">
            <a class="nav-link" href="<?= esc(url('admin/dashboard')) ?>"><?= icon('lucide', 'layout-dashboard', 20) ?> Dashboard</a>
            <a class="nav-link" href="<?= esc(url('admin/shops')) ?>"><?= icon('lucide', 'store', 20) ?> Shops</a>
            <a class="nav-link" href="<?= esc(url('admin/plans')) ?>"><?= icon('lucide', 'layers', 20) ?> Plans</a>
            <a class="nav-link" href="<?= esc(url('admin/payments')) ?>"><?= icon('lucide', 'banknote', 20) ?> Payments</a>
            <a class="nav-link" href="<?= esc(url('admin/tools')) ?>"><?= icon('lucide', 'wrench', 20) ?> Tools</a>
            <a class="nav-link" href="<?= esc(url('admin/templates')) ?>"><?= icon('lucide', 'layout-template', 20) ?> Templates</a>
            <a class="nav-link" href="<?= esc(url('admin/settings')) ?>"><?= icon('lucide', 'settings', 20) ?> Settings</a>
            <a class="nav-link" href="<?= esc(url('admin/reports')) ?>"><?= icon('lucide', 'bar-chart-3', 20) ?> Reports</a>
            <a class="nav-link" href="<?= esc(url('admin/announcements')) ?>"><?= icon('lucide', 'megaphone', 20) ?> Announcements</a>
            <a class="nav-link" href="<?= esc(url('admin/activity')) ?>"><?= icon('lucide', 'scroll-text', 20) ?> Activity log</a>
            <a class="nav-link" href="<?= esc(url('admin/profile')) ?>"><?= icon('lucide', 'user', 20) ?> <?= esc(t('profile.title')) ?></a>
        </nav>
        <div class="mt-auto pt-6 text-xs opacity-70">
            <p><?= esc($user['name'] ?? '') ?> — Super Admin</p>
        </div>
    </aside>
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="app-header flex flex-wrap items-center gap-3 px-4 py-3">
            <a href="<?= esc(url('admin/dashboard')) ?>" class="font-bold md:hidden"><?= esc(t('app.name')) ?> · Admin</a>
            <div class="ml-auto flex items-center gap-2">
                <form method="post" action="<?= esc(url('profile/language')) ?>" class="flex items-center gap-1">
                    <?= csrf_field() ?>
                    <input type="hidden" name="redirect" value="admin/profile">
                    <label class="sr-only" for="lang-switch-admin"><?= esc(t('nav.language')) ?></label>
                    <select id="lang-switch-admin" name="language" onchange="this.form.submit()" class="input-compact">
                        <option value="bn"<?= current_locale() === 'bn' ? ' selected' : '' ?>>বাংলা</option>
                        <option value="en"<?= current_locale() === 'en' ? ' selected' : '' ?>>English</option>
                    </select>
                </form>
                <label class="sr-only" for="theme-switch-admin"><?= esc(t('nav.theme')) ?></label>
                <select id="theme-switch-admin" class="input-compact" data-theme-switcher data-csrf="<?= esc(csrf_token()) ?>" data-save-url="<?= esc(url('profile/theme')) ?>">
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
