<?php /** Confirm plan + duration before payment (M5 — FR-PAY-02, step 1). */ ?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('billing.subscribe_title')) ?></h1>

<section class="card mb-6 p-5">
    <h2 class="text-xl font-bold"><?= esc((new Plan())->displayName($plan)) ?></h2>
    <p class="mt-2 text-sm"><?= esc(t('billing.duration')) ?>: <strong><?= esc($duration === '1yr' ? t('billing.duration_1yr') : t('billing.duration_6mo')) ?></strong></p>
    <p class="mt-1 text-2xl font-bold"><?= esc(t('billing.amount')) ?>: <?= esc(money($amount)) ?></p>
    <ul class="mt-3 space-y-1 text-sm opacity-80">
        <li><?= esc(t('billing.limit_staff_label', ['n' => (int) $plan['max_staff'] === 0 ? t('billing.unlimited') : (string) $plan['max_staff']])) ?></li>
        <li><?= esc(t('billing.limit_storage_label', ['n' => (float) $plan['max_storage_gb'] <= 0 ? t('billing.unlimited') : (string) $plan['max_storage_gb']])) ?></li>
        <li><?= esc(t('billing.limit_jobs_label', ['n' => (int) $plan['max_jobs_per_month'] === 0 ? t('billing.unlimited') : (string) $plan['max_jobs_per_month']])) ?></li>
        <li><?= esc(t('billing.limit_customers_label', ['n' => (int) $plan['max_customers'] === 0 ? t('billing.unlimited') : (string) $plan['max_customers']])) ?></li>
    </ul>
</section>

<?php if ($methods === []): ?>
    <p class="flash flash-warning"><?= esc(t('payment.no_methods')) ?></p>
    <a class="btn-ghost" href="<?= esc(url('shop/billing/plans')) ?>"><?= esc(t('nav.back')) ?></a>
<?php else: ?>
    <h2 class="mb-3 text-lg font-semibold"><?= esc(t('payment.choose_method')) ?></h2>
    <div class="grid gap-3 sm:grid-cols-2">
        <?php foreach ($methods as $m): ?>
            <a class="card block p-4" href="<?= esc(url('shop/pay', ['plan' => $plan['id'], 'duration' => $duration, 'method' => $m['id']])) ?>">
                <span class="text-lg font-bold"><?= esc($m['name']) ?></span>
                <span class="mt-1 block text-sm opacity-80"><?= esc(t('payment.pay_amount', ['amount' => money($amount)])) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
    <p class="mt-4"><a class="link text-sm" href="<?= esc(url('shop/billing/plans')) ?>"><?= esc(t('nav.back')) ?></a></p>
<?php endif; ?>
