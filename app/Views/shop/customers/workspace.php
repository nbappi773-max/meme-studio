<?php /** Customer workspace (FR-CUST-02/05/07). $customer, $jobs, $files, $outputs (grouped), $outstanding_due, $reusable, $is_locked. */ ?>
<h1 class="mb-1 text-2xl font-bold"><?= esc($customer['name']) ?></h1>
<p class="mb-6 text-sm opacity-70"><?= esc($customer['mobile']) ?><?= !empty($customer['address']) ? ' · ' . esc($customer['address']) : '' ?></p>

<section class="card mb-6 p-5" aria-labelledby="details-heading">
    <h2 id="details-heading" class="mb-2 text-lg font-semibold"><?= esc(t('cust.workspace')) ?></h2>
    <dl class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">
        <div><dt class="opacity-70"><?= esc(t('cust.mobile')) ?></dt><dd class="font-semibold"><?= esc($customer['mobile']) ?></dd></div>
        <div><dt class="opacity-70"><?= esc(t('cust.last_visit')) ?></dt><dd><?= esc(format_date($customer['last_visit_at'] ?? null, 'd M Y')) ?></dd></div>
        <div><dt class="opacity-70"><?= esc(t('cust.address')) ?></dt><dd><?= esc($customer['address'] ?? '—') ?></dd></div>
        <div><dt class="opacity-70"><?= esc(t('cust.note')) ?></dt><dd><?= esc($customer['note'] ?? '—') ?></dd></div>
        <div><dt class="opacity-70"><?= esc(t('cust.outstanding_due')) ?></dt><dd class="font-bold"><?= $outstanding_due > 0 ? esc(money($outstanding_due)) : '—' ?></dd></div>
        <div><dt class="opacity-70"><?= esc(t('cust.jobs_count')) ?></dt><dd><?= count($jobs) ?></dd></div>
    </dl>
    <p class="mt-4 flex flex-wrap gap-2">
        <?php if (!$is_locked && RBAC::can('jobs.create')): ?>
            <a class="btn-primary" href="<?= esc(url('shop/jobs/create', ['customer_id' => $customer['id']])) ?>"><?= icon('lucide', 'plus', 20) ?> <?= esc(t('cust.new_job')) ?></a>
        <?php endif; ?>
        <?php if (!$is_locked && RBAC::can('customers.manage')): ?>
            <a class="btn-secondary" href="<?= esc(url('shop/customers/edit', ['id' => $customer['id']])) ?>"><?= icon('lucide', 'pencil', 20) ?> <?= esc(t('form.edit')) ?></a>
        <?php endif; ?>
        <a class="btn-secondary" href="<?= esc(url('shop/customers')) ?>"><?= esc(t('nav.back')) ?></a>
    </p>
</section>

<?php if ($reusable !== []): ?>
<section class="card mb-6 p-5" aria-labelledby="reuse-heading">
    <h2 id="reuse-heading" class="mb-2 text-lg font-semibold"><?= esc(t('cust.reuse_saved')) ?></h2>
    <ul class="flex flex-col gap-1 text-sm">
        <?php foreach ($reusable as $f): ?>
            <li><?= icon('lucide', $f['type'] === 'signature' ? 'pen-line' : 'image', 16) ?> <?= esc($f['original_name']) ?> — <a class="link" href="<?= esc(url('shop/files/download', ['id' => $f['id']])) ?>"><?= esc(t('file.download')) ?></a></li>
        <?php endforeach; ?>
    </ul>
    <p class="mt-2 text-xs opacity-70"><?= esc(t('cust.reuse_hint')) ?></p>
</section>
<?php endif; ?>

<section class="card mb-6 p-5" aria-labelledby="jobs-heading">
    <h2 id="jobs-heading" class="mb-3 text-lg font-semibold"><?= esc(t('cust.job_history')) ?></h2>
    <?php if ($jobs === []): ?>
        <p class="text-sm opacity-70"><?= esc(t('cust.no_jobs')) ?></p>
    <?php else: ?>
    <div class="overflow-x-auto">
    <table class="w-full min-w-[480px] text-sm">
        <thead><tr class="border-b text-left"><th class="p-2"><?= esc(t('job.job_number')) ?></th><th class="p-2"><?= esc(t('job.status')) ?></th><th class="p-2"><?= esc(t('job.total')) ?></th><th class="p-2"><?= esc(t('job.due')) ?></th><th class="p-2"><?= esc(t('job.created')) ?></th><th class="p-2"></th></tr></thead>
        <tbody>
        <?php foreach ($jobs as $job): ?>
            <tr class="border-b last:border-0">
                <td class="p-2 font-semibold"><a class="link" href="<?= esc(url('shop/jobs/view', ['id' => $job['id']])) ?>"><?= esc($job['job_number']) ?></a></td>
                <td class="p-2"><?= esc(Job::statusLabel((string) $job['status'])) ?></td>
                <td class="p-2"><?= esc(money($job['total'])) ?></td>
                <td class="p-2"><?= (float) $job['amount_due'] > 0 ? esc(money($job['amount_due'])) : '—' ?></td>
                <td class="p-2"><?= esc(format_date($job['created_at'], 'd M Y')) ?></td>
                <td class="p-2 text-right"><a class="link" href="<?= esc(url('shop/receipt', ['id' => $job['id']])) ?>"><?= esc(t('job.receipt')) ?></a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</section>

<section class="card mb-6 p-5" aria-labelledby="files-heading">
    <h2 id="files-heading" class="mb-3 text-lg font-semibold"><?= esc(t('cust.files')) ?></h2>
    <?php if ($files === []): ?>
        <p class="text-sm opacity-70"><?= esc(t('cust.no_files')) ?></p>
    <?php else: ?>
        <ul class="flex flex-col gap-1 text-sm">
        <?php foreach ($files as $f): ?>
            <li class="flex flex-wrap justify-between gap-2">
                <span><?= esc($f['original_name']) ?> · <?= esc(FileStorageService::humanSize((int) $f['size_bytes'])) ?><?= !empty($f['tool_key']) ? ' · ' . esc($f['tool_key']) : '' ?></span>
                <span><a class="link" href="<?= esc(url('shop/files/download', ['id' => $f['id']])) ?>"><?= esc(t('file.download')) ?></a></span>
            </li>
        <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php if (!$is_locked && RBAC::can('files.manage')): ?>
        <p class="mt-3"><a class="btn-secondary" href="<?= esc(url('shop/files/upload', ['customer_id' => $customer['id']])) ?>"><?= icon('lucide', 'upload', 20) ?> <?= esc(t('file.upload')) ?></a></p>
    <?php endif; ?>
</section>

<section class="card p-5" aria-labelledby="outputs-heading">
    <h2 id="outputs-heading" class="mb-3 text-lg font-semibold"><?= esc(t('cust.outputs')) ?></h2>
    <?php $anyOutput = false; foreach ($outputs as $groupRows) { if ($groupRows !== []) { $anyOutput = true; } } ?>
    <?php if (!$anyOutput): ?>
        <p class="text-sm opacity-70"><?= esc(t('cust.no_outputs')) ?></p>
    <?php else: ?>
        <?php foreach ($outputs as $group => $groupRows): if ($groupRows === []) continue; ?>
            <h3 class="mt-4 mb-2 font-semibold"><?= esc(t('cust.group_' . $group)) ?> (<?= count($groupRows) ?>)</h3>
            <ul class="flex flex-col gap-1 text-sm">
            <?php foreach ($groupRows as $o): ?>
                <li class="flex flex-wrap justify-between gap-2">
                    <span><?= esc($o['title'] ?? $o['tool_key']) ?> · <?= esc(format_date($o['created_at'], 'd M Y')) ?></span>
                    <?php if (!empty($o['output_file_id'])): ?><span><a class="link" href="<?= esc(url('shop/files/download', ['id' => $o['output_file_id']])) ?>"><?= esc(t('file.download')) ?></a></span><?php endif; ?>
                </li>
            <?php endforeach; ?>
            </ul>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
