<?php /** 404 page. */ ?>
<div class="card p-6 text-center">
    <h1 class="mb-2 text-2xl font-bold">404 — <?= esc(t('error.not_found')) ?></h1>
    <p class="mb-6 text-sm opacity-80"><?= esc(t('error.not_found_detail')) ?></p>
    <a class="btn-primary inline-block" href="<?= esc(url(Auth::check() ? Auth::homeRoute() : 'login')) ?>"><?= esc(t('error.go_home')) ?></a>
</div>
