<?php
/** Live pricing (M7, FR-CFG-01). $plans comes from Plan::active() — the
 * Admin-changeable plans table. NO price is hard-coded in this file: the
 * 6-month price is price_6mo, the 1-year price is price_1yr, the discount
 * is discount_percent, and the limits are the plan's own columns. A price
 * change in Admin → this page changes with no code change. The duration
 * toggle is client-side only (app.js, [data-pricing-toggle]) and swaps
 * which stored price is shown; it never invents a price. */
?>
<section id="pricing" class="mb-6">
    <h2 class="mb-1 text-center text-2xl font-bold"><?= esc(t('landing.pricing_title')) ?></h2>
    <p class="mb-4 text-center text-sm opacity-80"><?= esc(t('landing.pricing_hint')) ?></p>
    <div class="mb-4 flex justify-center gap-2" role="group" aria-label="<?= esc(t('landing.duration')) ?>">
        <button type="button" class="btn-secondary" data-pricing-toggle="6mo" data-label-6mo="<?= esc(t('billing.duration_6mo')) ?>" data-label-1yr="<?= esc(t('billing.duration_1yr')) ?>" aria-pressed="true"><?= esc(t('billing.duration_6mo')) ?></button>
        <button type="button" class="btn-secondary" data-pricing-toggle="1yr" data-label-6mo="<?= esc(t('billing.duration_6mo')) ?>" data-label-1yr="<?= esc(t('billing.duration_1yr')) ?>" aria-pressed="false"><?= esc(t('billing.duration_1yr')) ?></button>
    </div>
    <?php if ($plans === []): ?>
        <p class="card p-4 text-center text-sm opacity-80"><?= esc(t('landing.no_plans')) ?></p>
    <?php else: ?>
    <div class="landing-plans grid gap-3 md:grid-cols-3">
        <?php foreach ($plans as $plan): ?>
        <article class="card flex flex-col p-5">
            <h3 class="mb-1 text-xl font-bold"><?= esc($plan['display_name']) ?></h3>
            <p class="mb-3 text-2xl font-bold" data-price-6mo="<?= esc(money($plan['price_6mo'])) ?>" data-price-1yr="<?= esc(money($plan['price_1yr'])) ?>">
                <span data-price-value><?= esc(money($plan['price_6mo'])) ?></span>
                <span class="text-sm font-normal opacity-70" data-price-duration><?= esc(t('billing.duration_6mo')) ?></span>
            </p>
            <?php if ((int) $plan['discount'] > 0): ?>
                <p class="mb-3 text-sm font-semibold text-[var(--accent)]"><?= esc(t('billing.yearly_saves', ['percent' => $plan['discount']])) ?></p>
            <?php endif; ?>
            <ul class="mb-4 flex-1 text-sm">
                <li><?= esc(t('billing.limit_staff_label', ['n' => $plan['max_staff']])) ?></li>
                <li><?= esc(t('billing.limit_storage_label', ['n' => $plan['max_storage_gb']])) ?></li>
                <li><?= esc(t('billing.limit_jobs_label', ['n' => (int) $plan['max_jobs_per_month'] === 0 ? t('billing.unlimited') : (string) $plan['max_jobs_per_month']])) ?></li>
                <li><?= esc(t('billing.limit_customers_label', ['n' => (int) $plan['max_customers'] === 0 ? t('billing.unlimited') : (string) $plan['max_customers']])) ?></li>
            </ul>
            <a class="btn-primary mt-auto" href="<?= esc(url('signup-cta')) ?>"><?= esc(t('landing.cta_trial')) ?></a>
        </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <p class="mt-3 text-center text-xs opacity-70"><?= esc(t('landing.pricing_live_note')) ?></p>
</section>
