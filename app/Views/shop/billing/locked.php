<?php /** Paywall for a locked shop (M5 — FR-SHOP-04, §10.3). See BillingController::locked(). */ ?>
<div class="card mb-6 p-6 text-center">
    <div class="mb-3 flex justify-center"><?= icon('lucide', 'lock', 24, t('trial.locked_title')) ?></div>
    <h1 class="mb-2 text-2xl font-bold"><?= esc(t('trial.locked_title')) ?></h1>
    <p class="mb-4 text-sm opacity-80"><?= esc($reason) ?></p>
    <p class="mb-6 rounded border border-[var(--border)] p-3 text-sm">
        <?= esc(t('common.read_only')) ?> — <?= esc(t('trial.locked_message')) ?>
    </p>
    <p class="mb-6 text-sm"><?= esc(t('billing.locked_pay_hint')) ?></p>
    <a class="btn-primary" href="<?= esc(url('shop/billing/plans')) ?>"><?= esc(t('trial.renew_button')) ?></a>
</div>

<h2 class="mb-3 text-lg font-semibold"><?= esc(t('billing.plans_title')) ?></h2>
<div class="grid gap-4 md:grid-cols-3">
    <?php foreach ($plans as $plan): ?>
        <section class="card flex flex-col p-5" aria-label="<?= esc((new Plan())->displayName($plan)) ?>">
            <h3 class="text-xl font-bold"><?= esc((new Plan())->displayName($plan)) ?></h3>
            <p class="mt-3 text-3xl font-bold"><?= esc(money($plan['price_6mo'])) ?> <span class="text-sm font-normal">/ <?= esc(t('billing.duration_6mo')) ?></span></p>
            <p class="mt-1 text-lg"><?= esc(money($plan['price_1yr'])) ?> <span class="text-sm font-normal">/ <?= esc(t('billing.duration_1yr')) ?></span></p>
            <div class="mt-4 flex flex-col gap-2">
                <a class="btn-primary w-full" href="<?= esc(url('shop/billing/subscribe', ['plan' => $plan['id'], 'duration' => '6mo'])) ?>"><?= esc(t('billing.choose_6mo', ['amount' => money($plan['price_6mo'])])) ?></a>
                <a class="btn-secondary w-full" href="<?= esc(url('shop/billing/subscribe', ['plan' => $plan['id'], 'duration' => '1yr'])) ?>"><?= esc(t('billing.choose_1yr', ['amount' => money($plan['price_1yr'])])) ?></a>
            </div>
        </section>
    <?php endforeach; ?>
</div>
