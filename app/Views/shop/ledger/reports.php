<?php /** Daily / monthly reports (M5 — FR-LEDGER-02). */ ?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('ledger.reports_title')) ?></h1>

<form method="get" action="<?= esc(url('shop/reports')) ?>" class="card mb-6 flex flex-wrap items-end gap-2 p-4 text-sm">
    <input type="hidden" name="route" value="shop/reports">
    <div>
        <label class="form-label" for="period"><?= esc(t('ledger.period')) ?></label>
        <select class="form-input" id="period" name="period">
            <option value="monthly"<?= $period === 'monthly' ? ' selected' : '' ?>><?= esc(t('ledger.monthly')) ?></option>
            <option value="daily"<?= $period === 'daily' ? ' selected' : '' ?>><?= esc(t('ledger.daily')) ?></option>
        </select>
    </div>
    <?php if ($period === 'daily'): ?>
        <div>
            <label class="form-label" for="date"><?= esc(t('receipt.date')) ?></label>
            <input class="form-input" type="date" id="date" name="date" value="<?= esc($report['date']) ?>">
        </div>
    <?php else: ?>
        <div>
            <label class="form-label" for="year"><?= esc(t('ledger.year')) ?></label>
            <input class="form-input" type="number" id="year" name="year" value="<?= esc((string) $report['year']) ?>" min="2000" max="2100">
        </div>
        <div>
            <label class="form-label" for="month"><?= esc(t('ledger.month')) ?></label>
            <input class="form-input" type="number" id="month" name="month" value="<?= esc((string) $report['month']) ?>" min="1" max="12">
        </div>
    <?php endif; ?>
    <button class="btn-secondary" type="submit"><?= esc(t('form.search')) ?></button>
    <a class="btn-ghost" href="<?= esc(url('shop/reports/export-pdf', $period === 'daily' ? ['period' => 'daily', 'date' => $report['date']] : ['period' => 'monthly', 'year' => $report['year'], 'month' => $report['month']])) ?>"><?= esc(t('receipt.download_pdf')) ?></a>
    <a class="btn-ghost" href="<?= esc(url('shop/reports/export', ['from' => $report['from'], 'to' => $report['to']])) ?>"><?= esc(t('ledger.export_csv')) ?></a>
</form>

<section class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4" aria-label="<?= esc(t('ledger.totals_title')) ?>">
    <div class="card p-4">
        <p class="text-sm opacity-70"><?= esc(t('ledger.jobs')) ?></p>
        <p class="text-2xl font-bold"><?= esc((string) $report['jobs']) ?></p>
    </div>
    <div class="card p-4">
        <p class="text-sm opacity-70"><?= esc(t('ledger.charged')) ?></p>
        <p class="text-2xl font-bold"><?= esc(money($report['charged'])) ?></p>
    </div>
    <div class="card p-4">
        <p class="text-sm opacity-70"><?= esc(t('ledger.income')) ?></p>
        <p class="text-2xl font-bold"><?= esc(money($report['income'])) ?></p>
    </div>
    <div class="card p-4">
        <p class="text-sm opacity-70"><?= esc(t('ledger.dues_outstanding')) ?></p>
        <p class="text-2xl font-bold"><?= esc(money($report['dues_outstanding'])) ?></p>
    </div>
</section>

<section class="card mb-6 p-5" aria-labelledby="status-heading">
    <h2 id="status-heading" class="mb-3 text-lg font-semibold"><?= esc(t('ledger.by_status')) ?></h2>
    <ul class="grid gap-2 text-sm sm:grid-cols-5">
        <?php foreach ($report['by_status'] as $s => $count): ?>
            <li class="rounded border border-[var(--border)] px-3 py-2"><?= esc(t('ledger.status_' . $s)) ?>: <strong><?= esc((string) $count) ?></strong></li>
        <?php endforeach; ?>
    </ul>
</section>

<?php if ($period === 'monthly' && !empty($report['by_day'])): ?>
<section class="card mb-6 p-5" aria-labelledby="day-heading">
    <h2 id="day-heading" class="mb-3 text-lg font-semibold"><?= esc(t('ledger.by_day')) ?></h2>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b">
                    <th class="py-2 pr-2"><?= esc(t('receipt.date')) ?></th>
                    <th class="py-2 pr-2"><?= esc(t('ledger.jobs')) ?></th>
                    <th class="py-2 pr-2"><?= esc(t('ledger.charged')) ?></th>
                    <th class="py-2 pr-2"><?= esc(t('ledger.income')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($report['by_day'] as $day): ?>
                    <tr class="border-b">
                        <td class="py-2 pr-2"><?= esc($day['d']) ?></td>
                        <td class="py-2 pr-2"><?= esc((string) $day['jobs']) ?></td>
                        <td class="py-2 pr-2"><?= esc(money($day['charged'])) ?></td>
                        <td class="py-2 pr-2"><?= esc(money($day['income'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<section class="card p-5" aria-labelledby="top-heading">
    <h2 id="top-heading" class="mb-3 text-lg font-semibold"><?= esc(t('ledger.top_services')) ?></h2>
    <?php if ($report['top_services'] === []): ?>
        <p class="text-sm opacity-80"><?= esc(t('ledger.no_data')) ?></p>
    <?php else: ?>
        <ol class="divide-y text-sm">
            <?php foreach ($report['top_services'] as $i => $service): ?>
                <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                    <span><?= esc((string) ($i + 1)) ?>. <?= esc($service['service_name']) ?> · <?= esc(t('ledger.times', ['n' => $service['times']])) ?></span>
                    <strong><?= esc(money($service['revenue'])) ?></strong>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>
