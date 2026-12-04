<?php /** Shop ledger (M5 — FR-LEDGER-01–03). Computed from jobs; dues stay until paid. */ ?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('ledger.title')) ?></h1>

<section class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4" aria-label="<?= esc(t('ledger.totals_title')) ?>">
    <div class="card p-4">
        <p class="text-sm opacity-70"><?= esc(t('ledger.charged')) ?></p>
        <p class="text-2xl font-bold"><?= esc(money($totals_all['charged'])) ?></p>
        <p class="text-xs opacity-70"><?= esc(t('ledger.jobs_count', ['n' => $totals_all['jobs']])) ?></p>
    </div>
    <div class="card p-4">
        <p class="text-sm opacity-70"><?= esc(t('ledger.income')) ?></p>
        <p class="text-2xl font-bold"><?= esc(money($totals_all['paid'])) ?></p>
        <p class="text-xs opacity-70"><?= esc(t('ledger.paid_hint')) ?></p>
    </div>
    <div class="card p-4">
        <p class="text-sm opacity-70"><?= esc(t('ledger.dues_outstanding')) ?></p>
        <p class="text-2xl font-bold"><?= esc(money($dues_outstanding)) ?></p>
        <p class="text-xs opacity-70"><?= esc(t('ledger.due_hint')) ?></p>
    </div>
    <div class="card p-4">
        <p class="text-sm opacity-70"><?= esc(t('ledger.period_total')) ?></p>
        <p class="text-2xl font-bold"><?= esc(money($totals_period['paid'])) ?></p>
        <p class="text-xs opacity-70"><?= esc($from) ?> → <?= esc($to) ?></p>
    </div>
</section>

<section class="card mb-6 p-5" aria-labelledby="dues-heading">
    <h2 id="dues-heading" class="mb-3 text-lg font-semibold"><?= esc(t('ledger.customer_dues_title')) ?></h2>
    <?php if ($customer_dues === []): ?>
        <p class="text-sm opacity-80"><?= esc(t('ledger.no_dues')) ?></p>
    <?php else: ?>
        <ul class="divide-y text-sm">
            <?php foreach ($customer_dues as $due): ?>
                <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                    <span><?= esc($due['name']) ?> · <?= esc($due['mobile']) ?> · <?= esc(t('ledger.jobs_count', ['n' => $due['jobs']])) ?></span>
                    <strong><?= esc(money($due['due'])) ?></strong>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="card p-5" aria-labelledby="entries-heading">
    <h2 id="entries-heading" class="mb-3 text-lg font-semibold"><?= esc(t('ledger.entries_title')) ?></h2>
    <form method="get" action="<?= esc(url('shop/ledger')) ?>" class="mb-4 flex flex-wrap items-end gap-2 text-sm">
        <input type="hidden" name="route" value="shop/ledger">
        <div>
            <label class="form-label" for="from"><?= esc(t('ledger.from')) ?></label>
            <input class="form-input" type="date" id="from" name="from" value="<?= esc($from) ?>">
        </div>
        <div>
            <label class="form-label" for="to"><?= esc(t('ledger.to')) ?></label>
            <input class="form-input" type="date" id="to" name="to" value="<?= esc($to) ?>">
        </div>
        <div>
            <label class="form-label" for="status"><?= esc(t('receipt.status')) ?></label>
            <select class="form-input" id="status" name="status">
                <option value=""><?= esc(t('ledger.all_statuses')) ?></option>
                <?php foreach (['pending', 'in_progress', 'ready', 'delivered', 'cancelled'] as $s): ?>
                    <option value="<?= esc($s) ?>"<?= $status_filter === $s ? ' selected' : '' ?>><?= esc(t('ledger.status_' . $s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn-secondary" type="submit"><?= esc(t('form.search')) ?></button>
        <a class="btn-ghost" href="<?= esc(url('shop/reports/export', ['from' => $from, 'to' => $to])) ?>"><?= esc(t('ledger.export_csv')) ?></a>
    </form>
    <?php if ($entries === []): ?>
        <p class="text-sm opacity-80"><?= esc(t('ledger.no_data')) ?></p>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b">
                        <th class="py-2 pr-2"><?= esc(t('ledger.job_no')) ?></th>
                        <th class="py-2 pr-2"><?= esc(t('receipt.customer')) ?></th>
                        <th class="py-2 pr-2"><?= esc(t('receipt.date')) ?></th>
                        <th class="py-2 pr-2"><?= esc(t('receipt.total')) ?></th>
                        <th class="py-2 pr-2"><?= esc(t('receipt.paid')) ?></th>
                        <th class="py-2 pr-2"><?= esc(t('receipt.due')) ?></th>
                        <th class="py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $entry): ?>
                        <tr class="border-b">
                            <td class="py-2 pr-2"><?= esc($entry['job_number']) ?></td>
                            <td class="py-2 pr-2"><?= esc($entry['customer_name']) ?></td>
                            <td class="py-2 pr-2"><?= esc(format_date($entry['created_at'], 'd M Y')) ?></td>
                            <td class="py-2 pr-2"><?= esc(money($entry['total'])) ?></td>
                            <td class="py-2 pr-2"><?= esc(money($entry['amount_paid'])) ?></td>
                            <td class="py-2 pr-2"><?= esc(money($entry['amount_due'])) ?></td>
                            <td class="py-2"><a class="link" href="<?= esc(url('shop/ledger/receipt', ['job' => $entry['id'], 'format' => 'print'])) ?>"><?= esc(t('receipt.title')) ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-sm font-semibold"><?= esc(t('ledger.period_total')) ?>: <?= esc(money($totals_period['charged'])) ?> · <?= esc(t('ledger.income')) ?>: <?= esc(money($totals_period['paid'])) ?> · <?= esc(t('ledger.due')) ?>: <?= esc(money($totals_period['due'])) ?></p>
    <?php endif; ?>
</section>
