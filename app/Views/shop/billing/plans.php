<?php /** Plan list with live prices, both durations (M5 — PRD §10.1, FR-CFG-01). */ ?>
<h1 class="mb-2 text-2xl font-bold"><?= esc(t('billing.plans_title')) ?></h1>
<p class="mb-6 text-sm opacity-80"><?= esc(t('billing.plans_hint')) ?></p>

<?php if ($status['is_trial']): ?>
    <p class="flash flash-info"><?= esc($status['days_remaining'] === 1 ? t('trial.days_remaining_one') : t('trial.days_remaining', ['days' => $status['days_remaining']])) ?> — <?= esc(t('billing.trial_uses_hint', ['total' => $trial_limit])) ?></p>
<?php endif; ?>

<div class="grid gap-4 md:grid-cols-3">
    <?php foreach ($plans as $plan): ?>
        <?php $isCurrent = $status['plan'] !== null && (int) $status['plan']['id'] === (int) $plan['id'] && $status['is_paid']; ?>
        <section class="card flex flex-col p-5" aria-label="<?= esc((new Plan())->displayName($plan)) ?>">
            <h2 class="text-xl font-bold"><?= esc((new Plan())->displayName($plan)) ?></h2>
            <?php if ($isCurrent): ?><p class="mt-1 text-sm font-semibold"><?= esc(t('billing.current_plan')) ?></p><?php endif; ?>
            <p class="mt-3 text-3xl font-bold"><?= esc(money($plan['price_6mo_value'])) ?> <span class="text-sm font-normal">/ <?= esc(t('billing.duration_6mo')) ?></span></p>
            <p class="mt-1 text-lg"><?= esc(money($plan['price_1yr_value'])) ?> <span class="text-sm font-normal">/ <?= esc(t('billing.duration_1yr')) ?></span></p>
            <?php if ($plan['price_1yr_value'] > 0 && $plan['price_1yr_value'] < 2 * $plan['price_6mo_value']): ?>
                <p class="mt-1 text-sm opacity-80"><?= esc(t('billing.yearly_saves', ['percent' => $plan['discount_percent_value']])) ?></p>
            <?php endif; ?>
            <ul class="mt-4 flex-1 space-y-1 text-sm">
                <li><?= esc(t('billing.limit_staff_label', ['n' => (int) $plan['max_staff'] === 0 ? t('billing.unlimited') : (string) $plan['max_staff']])) ?></li>
                <li><?= esc(t('billing.limit_storage_label', ['n' => (float) $plan['max_storage_gb'] <= 0 ? t('billing.unlimited') : (string) $plan['max_storage_gb']])) ?></li>
                <li><?= esc(t('billing.limit_jobs_label', ['n' => (int) $plan['max_jobs_per_month'] === 0 ? t('billing.unlimited') : (string) $plan['max_jobs_per_month']])) ?></li>
                <li><?= esc(t('billing.limit_customers_label', ['n' => (int) $plan['max_customers'] === 0 ? t('billing.unlimited') : (string) $plan['max_customers']])) ?></li>
            </ul>
            <div class="mt-4 flex flex-col gap-2">
                <a class="btn-primary w-full" href="<?= esc(url('shop/billing/subscribe', ['plan' => $plan['id'], 'duration' => '6mo'])) ?>"><?= esc(t('billing.choose_6mo', ['amount' => money($plan['price_6mo_value'])])) ?></a>
                <a class="btn-secondary w-full" href="<?= esc(url('shop/billing/subscribe', ['plan' => $plan['id'], 'duration' => '1yr'])) ?>"><?= esc(t('billing.choose_1yr', ['amount' => money($plan['price_1yr_value'])])) ?></a>
            </div>
        </section>
    <?php endforeach; ?>
</div>
