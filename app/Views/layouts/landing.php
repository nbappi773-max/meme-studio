<?php
/**
 * Meme Studio — landing layout (M7). Public, full-width (unlike the
 * max-w-md public/auth layout): hero, features, live pricing, footer.
 * Theme + Tailwind + icons like the other layouts; the theme switcher here
 * is local-only (no data-save-url: visitors have no account yet, so the
 * choice lives in localStorage until they register — theme.js handles it).
 * Language switcher posts to the guest 'language' route (session-only).
 */
$themePref = $_SESSION['theme_preference'] ?? 'system';
?><!DOCTYPE html>
<html lang="<?= esc(current_locale()) ?>" data-theme-pref="<?= esc($themePref) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= esc(csrf_token()) ?>">
<meta name="description" content="<?= esc(t('landing.meta_description')) ?>">
<title><?= esc($title ?? t('app.name')) ?> — <?= esc(t('app.tagline')) ?></title>
<script src="<?= esc(asset('js/theme.js')) ?>"></script>
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config = { darkMode: 'class', theme: { extend: { colors: { ink: '#16110E', royal: '#244BB5', ember: '#F28B45', cream: '#F7F3EC' } } } };</script>
<link rel="stylesheet" href="<?= esc(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= esc(asset('vendor/fontawesome/css/all.min.css')) ?>">
</head>
<body class="min-h-screen">
<header class="app-header sticky top-0 z-10">
    <div class="mx-auto flex w-full max-w-6xl flex-wrap items-center gap-3 px-4 py-3">
        <a href="<?= esc(url('')) ?>" class="flex items-center gap-2 text-xl font-bold">
            <?= icon('lucide', 'camera', 24, t('app.name')) ?><span><?= esc(t('app.name')) ?></span>
        </a>
        <button type="button" class="btn-ghost ml-auto md:hidden" data-landing-menu aria-expanded="false" aria-label="<?= esc(t('landing.menu')) ?>"><?= icon('lucide', 'menu', 20, t('landing.menu')) ?></button>
        <nav class="landing-nav hidden w-full flex-col gap-1 text-sm md:ml-auto md:flex md:w-auto md:flex-row md:items-center md:gap-4" aria-label="<?= esc(t('nav.home')) ?>">
            <a class="nav-link" href="<?= esc(url('')) ?>#features"><?= esc(t('landing.nav_features')) ?></a>
            <a class="nav-link" href="<?= esc(url('pricing')) ?>"><?= esc(t('landing.nav_pricing')) ?></a>
            <a class="nav-link" href="<?= esc(url('login')) ?>"><?= icon('lucide', 'log-in', 20) ?> <?= esc(t('nav.login')) ?></a>
            <a class="btn-primary" href="<?= esc(url('signup-cta')) ?>"><?= esc(t('landing.cta_trial')) ?></a>
        </nav>
        <div class="flex items-center gap-2">
            <form method="post" action="<?= esc(url('language')) ?>" class="flex items-center gap-1">
                <?= csrf_field() ?>
                <input type="hidden" name="redirect" value="<?= esc($_GET['route'] ?? '') ?>">
                <label class="sr-only" for="lang-switch-landing"><?= esc(t('nav.language')) ?></label>
                <select id="lang-switch-landing" name="language" onchange="this.form.submit()" class="input-compact">
                    <option value="bn"<?= current_locale() === 'bn' ? ' selected' : '' ?>>বাংলা</option>
                    <option value="en"<?= current_locale() === 'en' ? ' selected' : '' ?>>English</option>
                </select>
            </form>
            <label class="sr-only" for="theme-switch-landing"><?= esc(t('nav.theme')) ?></label>
            <select id="theme-switch-landing" class="input-compact" data-theme-switcher>
                <option value="system"<?= $themePref === 'system' ? ' selected' : '' ?>><?= esc(t('profile.theme_system')) ?></option>
                <option value="light"<?= $themePref === 'light' ? ' selected' : '' ?>><?= esc(t('profile.theme_light')) ?></option>
                <option value="dark"<?= $themePref === 'dark' ? ' selected' : '' ?>><?= esc(t('profile.theme_dark')) ?></option>
            </select>
        </div>
    </div>
</header>
<main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6">
    <?php foreach ($flashes as $flash): ?>
        <div role="alert" class="flash flash-<?= esc($flash['type']) ?>"><?= esc($flash['message']) ?></div>
    <?php endforeach; ?>
    <?php require $viewFile; ?>
</main>
<?php require __DIR__ . '/../landing/_footer.php'; ?>
<script src="<?= esc(asset('vendor/lucide/lucide.min.js')) ?>"></script>
<script src="<?= esc(asset('js/app.js')) ?>"></script>
</body>
</html>
