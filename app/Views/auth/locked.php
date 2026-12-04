<?php /** Locked / paywall screen (M1 shell; M5 built the payment flow; M7 updated the copy + links). */ ?>
<div class="card p-6 text-center">
    <div class="mb-3 flex justify-center"><?= icon('lucide', 'lock', 24, t('trial.locked_title')) ?></div>
    <h1 class="mb-2 text-2xl font-bold"><?= esc(t('trial.locked_title')) ?></h1>
    <p class="mb-4 text-sm opacity-80"><?= esc($reason ?? t('trial.locked_message')) ?></p>
    <p class="mb-6 rounded border border-[var(--border)] p-3 text-sm">
        <?= esc(t('common.read_only')) ?> — <?= esc(t('trial.locked_message')) ?>
    </p>
    <a class="btn-primary inline-block" href="<?= esc(url('shop/billing')) ?>"><?= esc(t('trial.renew_button')) ?></a>
    <p class="mt-4 text-sm opacity-80"><?= esc(t('trial.locked_pay_hint')) ?></p>
    <p class="mt-2 text-xs opacity-60">
        <a class="link" href="<?= esc(url('shop/billing/plans')) ?>"><?= esc(t('billing.plans_title')) ?></a>
        &middot;
        <a class="link" href="<?= esc(url('profile')) ?>"><?= esc(t('profile.title')) ?></a>
    </p>
</div>
