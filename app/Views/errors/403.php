<?php /** 403 page (FR-RBAC-01). */ ?>
<div class="card p-6 text-center">
    <h1 class="mb-2 text-2xl font-bold">403 — <?= esc(t('error.forbidden')) ?></h1>
    <p class="mb-6 text-sm opacity-80"><?= esc(t('error.forbidden_detail')) ?></p>
    <a class="btn-primary inline-block" href="<?= esc(url(Auth::check() ? Auth::homeRoute() : 'login')) ?>"><?= esc(t('error.go_home')) ?></a>
</div>
