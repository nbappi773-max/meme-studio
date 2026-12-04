<?php
/**
 * Meme Studio — public layout (M1). Guest pages: login, register, forgot,
 * reset, 404. Theme + Tailwind + icons, no sidebar. Signed-in users never
 * stay here (Router guest routes redirect them home).
 */
$themePref = $_SESSION['theme_preference'] ?? 'system';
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
<main class="mx-auto flex min-h-screen w-full max-w-md flex-col justify-center px-4 py-10">
    <div class="mb-6 text-center">
        <a href="<?= esc(url('login')) ?>" class="inline-flex items-center gap-2 text-2xl font-bold">
            <?= icon('lucide', 'camera', 24, t('app.name')) ?>
            <span><?= esc(t('app.name')) ?></span>
        </a>
        <p class="mt-1 text-sm opacity-70"><?= esc(t('app.tagline')) ?></p>
    </div>
    <?php foreach ($flashes as $flash): ?>
        <div role="alert" class="flash flash-<?= esc($flash['type']) ?>"><?= esc($flash['message']) ?></div>
    <?php endforeach; ?>
    <?php require $viewFile; ?>
    <p class="mt-8 text-center text-xs opacity-60">Meme Studio — <?= esc(t('app.tagline')) ?></p>
</main>
<script src="<?= esc(asset('vendor/lucide/lucide.min.js')) ?>"></script>
<script src="<?= esc(asset('js/app.js')) ?>"></script>
</body>
</html>
