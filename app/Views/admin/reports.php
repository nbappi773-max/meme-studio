<?php
/**
 * Admin platform reports (M6). $from, $to, $shops_by_plan,
 * $revenue_by_period, $revenue_by_method, $trial_conversion,
 * $payments_by_status.
 */
?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('admin.reports')) ?></h1>

<form method="get" action="<?= esc(url('admin/reports')) ?>" class="card mb-6 flex flex-wrap items-end gap-3 p-4">
    <div><label class="form-label" for="from"><?= esc(t('admin.from')) ?></label><input class="form-input" type="date" id="from" name="from" value="<?= esc($from) ?>"></div>
    <div><label class="form-label" for="to"><?= esc(t('admin.to')) ?></label><input class="form-input" type="date" id="to" name="to" value="<?= esc($to) ?>"></div>
    <button type="submit" class="btn-secondary"><?= esc(t('form.search')) ?></button>
    <a class="btn-ghost underline" href="<?= esc(url('admin/reports/mail-logs')) ?>"><?= esc(t('admin.view_mail_logs')) ?></a>
</form>

<section class="card mb-6 p-5" aria-labelledby="plan-heading">
    <h2 id="plan-heading" class="mb-3 text-lg font-semibold"><?= esc(t('admin.report_shops_by_plan')) ?></h2>
    <?php if ($shops_by_plan === []): ?><p class="text-sm opacity-70"><?= esc(t('admin.no_data')) ?></p>
    <?php else: ?>
        <table class="w-full text-left text-sm">
            <thead><tr><th class="py-2 pr-2"><?= esc(t('admin.plan')) ?></th><th class="py-2 pr-2"><?= esc(t('admin.status')) ?></th><th class="py-2"><?= esc(t('admin.shops')) ?></th></tr></thead>
            <tbody><?php foreach ($shops_by_plan as $r): ?><tr class="border-t"><td class="py-2 pr-2"><?= esc($r['plan'] ?? t('admin.no_plan')) ?></td><td class="py-2 pr-2"><?= esc($r['status']) ?></td><td class="py-2"><?= (int) $r['shops'] ?></td></tr><?php endforeach; ?></tbody>
        </table>
    <?php endif; ?>
</section>

<section class="card mb-6 p-5" aria-labelledby="rev-heading">
    <h2 id="rev-heading" class="mb-3 text-lg font-semibold"><?= esc(t('admin.report_revenue_period')) ?></h2>
    <?php if ($revenue_by_period === []): ?><p class="text-sm opacity-70"><?= esc(t('admin.no_data')) ?></p>
    <?php else: ?>
        <table class="w-full text-left text-sm">
            <thead><tr><th class="py-2 pr-2"><?= esc(t('admin.period')) ?></th><th class="py-2 pr-2"><?= esc(t('admin.payments')) ?></th><th class="py-2"><?= esc(t('admin.revenue')) ?></th></tr></thead>
            <tbody><?php foreach ($revenue_by_period as $r): ?><tr class="border-t"><td class="py-2 pr-2"><?= esc($r['period']) ?></td><td class="py-2 pr-2"><?= (int) $r['payments'] ?></td><td class="py-2"><?= esc(money($r['revenue'])) ?></td></tr><?php endforeach; ?></tbody>
        </table>
    <?php endif; ?>
</section>

<section class="card mb-6 p-5" aria-labelledby="method-heading">
    <h2 id="method-heading" class="mb-3 text-lg font-semibold"><?= esc(t('admin.report_revenue_method')) ?></h2>
    <?php if ($revenue_by_method === []): ?><p class="text-sm opacity-70"><?= esc(t('admin.no_data')) ?></p>
    <?php else: ?>
        <table class="w-full text-left text-sm">
            <thead><tr><th class="py-2 pr-2"><?= esc(t('admin.method')) ?></th><th class="py-2 pr-2"><?= esc(t('admin.payments')) ?></th><th class="py-2"><?= esc(t('admin.revenue')) ?></th></tr></thead>
            <tbody><?php foreach ($revenue_by_method as $r): ?><tr class="border-t"><td class="py-2 pr-2"><?= esc($r['method']) ?></td><td class="py-2 pr-2"><?= (int) $r['payments'] ?></td><td class="py-2"><?= esc(money($r['revenue'])) ?></td></tr><?php endforeach; ?></tbody>
        </table>
    <?php endif; ?>
</section>

<section class="card mb-6 p-5" aria-labelledby="trial-heading">
    <h2 id="trial-heading" class="mb-3 text-lg font-semibold"><?= esc(t('admin.report_trial_conversion')) ?></h2>
    <p class="text-sm"><?= esc(t('admin.trial_conversion_text', ['ended' => $trial_conversion['trials_ended'], 'converted' => $trial_conversion['converted'], 'rate' => $trial_conversion['rate']])) ?></p>
</section>

<section class="card p-5" aria-labelledby="status-heading">
    <h2 id="status-heading" class="mb-3 text-lg font-semibold"><?= esc(t('admin.report_payments_status')) ?></h2>
    <?php if ($payments_by_status === []): ?><p class="text-sm opacity-70"><?= esc(t('admin.no_data')) ?></p>
    <?php else: ?>
        <table class="w-full text-left text-sm">
            <thead><tr><th class="py-2 pr-2"><?= esc(t('admin.status')) ?></th><th class="py-2 pr-2"><?= esc(t('admin.payments')) ?></th><th class="py-2"><?= esc(t('admin.amount')) ?></th></tr></thead>
            <tbody><?php foreach ($payments_by_status as $r): ?><tr class="border-t"><td class="py-2 pr-2"><?= esc($r['status']) ?></td><td class="py-2 pr-2"><?= (int) $r['payments'] ?></td><td class="py-2"><?= esc(money($r['amount'])) ?></td></tr><?php endforeach; ?></tbody>
        </table>
    <?php endif; ?>
</section>
