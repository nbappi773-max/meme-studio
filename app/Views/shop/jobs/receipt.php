<?php /** Printable receipt (FR-JOB-04, D9: browser print). $job, $items, $shop. White background, dark text — never themed (FR-PROFILE-04). */ ?>
<style>
    .receipt { background: #FFFFFF; color: #1B1713; max-width: 560px; margin: 0 auto; padding: 24px; border: 1px solid #999; }
    .receipt h1 { font-size: 1.5rem; font-weight: 700; }
    .receipt table { width: 100%; border-collapse: collapse; font-size: 0.95rem; }
    .receipt th, .receipt td { border-bottom: 1px solid #999; padding: 6px 4px; text-align: left; }
    .receipt th:last-child, .receipt td:last-child { text-align: right; }
    .receipt .totals td { border-bottom: none; }
    @media print { .receipt { border: none; padding: 0; } }
</style>
<div class="receipt">
    <h1><?= esc($shop['name'] ?? t('app.name')) ?></h1>
    <?php if (!empty($shop['address'])): ?><p><?= esc($shop['address']) ?></p><?php endif; ?>
    <?php if (!empty($shop['phone'])): ?><p><?= esc($shop['phone']) ?></p><?php endif; ?>
    <hr>
    <h2 class="mt-3 text-lg font-bold"><?= esc(t('receipt.title')) ?> — <?= esc($job['job_number']) ?></h2>
    <p><?= esc(t('job.customer')) ?>: <?= esc($job['customer_name']) ?> (<?= esc($job['customer_mobile']) ?>)</p>
    <p><?= esc(t('job.created')) ?>: <?= esc(format_date($job['created_at'])) ?></p>
    <?php if (!empty($job['delivered_at'])): ?><p><?= esc(t('job.delivered_at')) ?>: <?= esc(format_date($job['delivered_at'])) ?></p><?php endif; ?>
    <table class="mt-3">
        <thead><tr><th><?= esc(t('job.service')) ?></th><th><?= esc(t('job.quantity')) ?></th><th><?= esc(t('job.unit_price')) ?></th><th><?= esc(t('job.line_total')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($items as $item): ?>
            <tr><td><?= esc($item['service_name']) ?></td><td><?= esc((string) $item['quantity']) ?></td><td><?= esc(money($item['unit_price'])) ?></td><td><?= esc(money($item['line_total'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <table class="totals mt-3">
        <tr><td><strong><?= esc(t('job.total')) ?></strong></td><td><strong><?= esc(money($job['total'])) ?></strong></td></tr>
        <tr><td><?= esc(t('job.paid')) ?></td><td><?= esc(money($job['amount_paid'])) ?></td></tr>
        <tr><td><strong><?= esc(t('job.due')) ?></strong></td><td><strong><?= esc(money($job['amount_due'])) ?></strong></td></tr>
    </table>
    <?php if (!empty($job['delivery_note'])): ?><p class="mt-3"><?= esc(t('job.delivery_note')) ?>: <?= esc($job['delivery_note']) ?></p><?php endif; ?>
    <p class="mt-4 text-center"><?= esc(t('receipt.thanks')) ?></p>
</div>
<p class="mt-4 text-center">
    <button type="button" class="btn-primary" onclick="window.print()"><?= icon('lucide', 'printer', 20) ?> <?= esc(t('receipt.print')) ?></button>
    <a class="btn-secondary" href="<?= esc(url('shop/jobs/view', ['id' => $job['id']])) ?>"><?= esc(t('nav.back')) ?></a>
</p>
