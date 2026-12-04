<?php /** Job detail (FR-JOB-01/05). $job, $items, $files, $outputs, $is_locked. */ ?>
<h1 class="mb-1 text-2xl font-bold"><?= esc($job['job_number']) ?></h1>
<p class="mb-6 text-sm opacity-70"><?= esc($job['customer_name']) ?> · <?= esc($job['customer_mobile']) ?> — <?= esc(format_date($job['created_at'])) ?></p>

<section class="card mb-6 p-5">
    <dl class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
        <div><dt class="opacity-70"><?= esc(t('job.status')) ?></dt><dd class="font-bold"><?= esc(Job::statusLabel((string) $job['status'])) ?></dd></div>
        <div><dt class="opacity-70"><?= esc(t('job.total')) ?></dt><dd class="font-bold"><?= esc(money($job['total'])) ?></dd></div>
        <div><dt class="opacity-70"><?= esc(t('job.paid')) ?></dt><dd><?= esc(money($job['amount_paid'])) ?></dd></div>
        <div><dt class="opacity-70"><?= esc(t('job.due')) ?></dt><dd class="font-bold"><?= (float) $job['amount_due'] > 0 ? esc(money($job['amount_due'])) : '—' ?></dd></div>
        <div><dt class="opacity-70"><?= esc(t('job.delivery_note')) ?></dt><dd><?= esc($job['delivery_note'] ?? '—') ?></dd></div>
        <div><dt class="opacity-70"><?= esc(t('job.delivered_at')) ?></dt><dd><?= esc(format_date($job['delivered_at'])) ?></dd></div>
    </dl>
    <div class="mt-4">
        <h2 class="mb-2 font-semibold"><?= esc(t('job.items')) ?></h2>
        <ul class="flex flex-col gap-1 text-sm">
            <?php foreach ($items as $item): ?>
                <li class="flex justify-between gap-2"><span><?= esc($item['service_name']) ?> × <?= esc((string) $item['quantity']) ?> @ <?= esc(money($item['unit_price'])) ?></span><span><?= esc(money($item['line_total'])) ?></span></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <p class="mt-4 flex flex-wrap gap-2">
        <a class="btn-primary" href="<?= esc(url('shop/receipt', ['id' => $job['id']])) ?>"><?= icon('lucide', 'printer', 20) ?> <?= esc(t('job.receipt')) ?></a>
        <?php if (!$is_locked && RBAC::can('jobs.edit') && $job['status'] !== 'delivered' && $job['status'] !== 'cancelled'): ?>
            <a class="btn-secondary" href="<?= esc(url('shop/jobs/edit', ['id' => $job['id']])) ?>"><?= icon('lucide', 'pencil', 20) ?> <?= esc(t('form.edit')) ?></a>
        <?php endif; ?>
        <?php if (!$is_locked && RBAC::can('jobs.delete')): ?>
            <form method="post" action="<?= esc(url('shop/jobs/delete')) ?>" class="inline" onsubmit="return confirm(<?= esc(json_encode(t('job.delete_confirm'))) ?>)">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $job['id'] ?>">
                <button type="submit" class="btn-secondary"><?= icon('lucide', 'trash-2', 20) ?> <?= esc(t('form.delete')) ?></button>
            </form>
        <?php endif; ?>
        <a class="btn-secondary" href="<?= esc(url('shop/customers/view', ['id' => $job['customer_id']])) ?>"><?= esc(t('cust.workspace')) ?></a>
    </p>
</section>

<?php if (!$is_locked && RBAC::can('jobs.status') && $job['status'] !== 'delivered' && $job['status'] !== 'cancelled'): ?>
<section class="card mb-6 p-5">
    <h2 class="mb-3 font-semibold"><?= esc(t('job.status')) ?></h2>
    <div class="flex flex-wrap gap-2">
        <?php foreach (Job::STATUSES as $s): if ($s === $job['status']) continue; ?>
            <form method="post" action="<?= esc(url('shop/jobs/status')) ?>" class="inline">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $job['id'] ?>">
                <input type="hidden" name="status" value="<?= esc($s) ?>">
                <button type="submit" class="btn-secondary"><?= esc(Job::statusLabel($s)) ?></button>
            </form>
        <?php endforeach; ?>
    </div>
    <p class="mt-2 text-xs opacity-70"><?= esc(t('job.status_hint')) ?></p>
</section>
<?php endif; ?>

<?php if ($files !== [] || $outputs !== []): ?>
<section class="card p-5">
    <h2 class="mb-3 font-semibold"><?= esc(t('cust.files')) ?></h2>
    <ul class="flex flex-col gap-1 text-sm">
        <?php foreach ($files as $f): ?>
            <li><a class="link" href="<?= esc(url('shop/files/download', ['id' => $f['id']])) ?>"><?= esc($f['original_name']) ?></a><?= !empty($f['tool_key']) ? ' · ' . esc($f['tool_key']) : '' ?></li>
        <?php endforeach; ?>
        <?php foreach ($outputs as $o): if (!empty($o['output_file_id'])): ?>
            <li><a class="link" href="<?= esc(url('shop/files/download', ['id' => $o['output_file_id']])) ?>"><?= esc($o['title'] ?? $o['tool_key']) ?></a> · <?= esc($o['tool_key']) ?></li>
        <?php endif; endforeach; ?>
    </ul>
</section>
<?php endif; ?>
