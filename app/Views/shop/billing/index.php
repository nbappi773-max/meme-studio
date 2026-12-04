<?php /** Billing overview (M5): subscription status, trial uses, history (FR-PAY-04, FR-SHOP-03). */ ?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('billing.title')) ?></h1>

<section class="card mb-6 p-5" aria-labelledby="status-heading">
    <h2 id="status-heading" class="mb-2 text-lg font-semibold"><?= esc(t('billing.current_status')) ?></h2>
    <?php if ($status['is_paid']): ?>
        <p class="text-sm"><?= esc(t('billing.active_plan', ['plan' => (new Plan())->displayName($status['plan'] ?? ['name_en' => '', 'name_bn' => ''])])) ?></p>
        <p class="mt-1 text-sm"><?= esc(t('trial.subscription_active', ['date' => format_date($status['subscription_expires_at'], 'd M Y')])) ?></p>
        <p class="mt-1 text-sm opacity-80"><?= esc(t('billing.days_left', ['days' => $status['days_remaining']])) ?></p>
    <?php elseif ($status['is_trial']): ?>
        <p class="text-sm font-semibold"><?= esc(t('billing.on_trial')) ?></p>
        <p class="mt-1 text-sm"><?= esc($status['days_remaining'] === 1 ? t('trial.days_remaining_one') : t('trial.days_remaining', ['days' => $status['days_remaining']])) ?></p>
        <p class="mt-1 text-sm opacity-80"><?= esc(t('billing.trial_ends', ['date' => format_date($status['trial_ends_at'], 'd M Y')])) ?></p>
    <?php else: ?>
        <p class="text-sm font-semibold"><?= esc(t('trial.locked_title')) ?></p>
        <p class="mt-1 text-sm"><?= esc(t('trial.locked_expired')) ?></p>
    <?php endif; ?>
    <div class="mt-4 flex flex-wrap gap-2">
        <a class="btn-primary" href="<?= esc(url('shop/billing/plans')) ?>"><?= icon('lucide', 'crown', 20) ?> <?= esc(t('billing.choose_plan')) ?></a>
        <a class="btn-secondary" href="<?= esc(url('shop/billing/history')) ?>"><?= esc(t('billing.history_title')) ?></a>
    </div>
</section>

<?php if ($status['is_trial']): ?>
<section class="card mb-6 p-5" aria-labelledby="uses-heading">
    <h2 id="uses-heading" class="mb-2 text-lg font-semibold"><?= esc(t('billing.trial_uses_title')) ?></h2>
    <p class="mb-3 text-sm opacity-80"><?= esc(t('billing.trial_uses_hint', ['total' => $trial_limit])) ?></p>
    <ul class="grid gap-2 text-sm sm:grid-cols-2">
        <?php foreach ($usage as $toolKey => $remaining): ?>
            <li class="flex items-center justify-between rounded border border-[var(--border)] px-3 py-2">
                <span><?= esc($toolKey) ?></span>
                <span class="<?= $remaining <= 0 ? 'font-semibold' : '' ?>">
                    <?= $remaining === PHP_INT_MAX ? esc(t('billing.unlimited')) : esc(t('trial.uses_remaining', ['remaining' => $remaining, 'total' => $trial_limit])) ?>
                </span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<section class="card mb-6 p-5" aria-labelledby="recent-heading">
    <h2 id="recent-heading" class="mb-3 text-lg font-semibold"><?= esc(t('billing.recent_payments')) ?></h2>
    <?php if ($payments === []): ?>
        <p class="text-sm opacity-80"><?= esc(t('billing.no_payments')) ?></p>
    <?php else: ?>
        <ul class="divide-y text-sm">
            <?php foreach ($payments as $payment): ?>
                <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                    <span><?= esc(current_locale() === 'bn' ? (string) $payment['plan_name_bn'] : (string) $payment['plan_name_en']) ?> · <?= esc($payment['duration'] === '1yr' ? t('billing.duration_1yr') : t('billing.duration_6mo')) ?> · <?= esc(money($payment['amount'])) ?></span>
                    <span><?= esc(t('billing.status_' . $payment['status'])) ?> · <?= esc(format_date($payment['created_at'], 'd M Y')) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <a class="link mt-3 inline-block text-sm" href="<?= esc(url('shop/billing/history')) ?>"><?= esc(t('common.view_all')) ?></a>
</section>
