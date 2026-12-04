<?php /** Job queue (FR-JOB-02/05). $jobs, $filters, $customers, $page, $per_page, $total, $is_locked. */ ?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('job.queue')) ?></h1>

<form method="get" action="<?= esc(url('shop/jobs')) ?>" class="card mb-4 flex flex-col gap-2 p-4 sm:flex-row sm:flex-wrap">
    <input type="hidden" name="route" value="shop/jobs">
    <input class="form-input flex-1" name="q" type="search" value="<?= esc($filters['q']) ?>" placeholder="<?= esc(t('job.search_placeholder')) ?>">
    <select name="status" class="input-compact">
        <option value=""><?= esc(t('job.filter_status')) ?></option>
        <?php foreach (Job::STATUSES as $s): ?><option value="<?= esc($s) ?>"<?= $filters['status'] === $s ? ' selected' : '' ?>><?= esc(Job::statusLabel($s)) ?></option><?php endforeach; ?>
    </select>
    <input class="input-compact" name="date" type="date" value="<?= esc($filters['date']) ?>">
    <button type="submit" class="btn-primary"><?= icon('lucide', 'search', 20) ?> <?= esc(t('form.search')) ?></button>
    <?php if (!$is_locked && RBAC::can('jobs.create')): ?>
        <a class="btn-secondary" href="<?= esc(url('shop/jobs/create')) ?>"><?= icon('lucide', 'plus', 20) ?> <?= esc(t('job.new')) ?></a>
    <?php endif; ?>
</form>

<?php if ($jobs === []): ?>
    <div class="card p-6 text-center text-sm opacity-70"><?= esc(t('job.no_jobs')) ?></div>
<?php else: ?>
<div class="card overflow-x-auto">
    <table class="w-full min-w-[640px] text-sm">
        <thead><tr class="border-b text-left">
            <th class="p-3"><?= esc(t('job.job_number')) ?></th>
            <th class="p-3"><?= esc(t('job.customer')) ?></th>
            <th class="p-3"><?= esc(t('job.total')) ?></th>
            <th class="p-3"><?= esc(t('job.due')) ?></th>
            <th class="p-3"><?= esc(t('job.status')) ?></th>
            <th class="p-3"><?= esc(t('job.created')) ?></th>
            <th class="p-3"></th>
        </tr></thead>
        <tbody>
        <?php foreach ($jobs as $job): ?>
            <tr class="border-b last:border-0">
                <td class="p-3 font-semibold"><a class="link" href="<?= esc(url('shop/jobs/view', ['id' => $job['id']])) ?>"><?= esc($job['job_number']) ?></a></td>
                <td class="p-3"><?= esc($job['customer_name']) ?><br><span class="text-xs opacity-70"><?= esc($job['customer_mobile']) ?></span></td>
                <td class="p-3"><?= esc(money($job['total'])) ?></td>
                <td class="p-3"><?= (float) $job['amount_due'] > 0 ? esc(money($job['amount_due'])) : '—' ?></td>
                <td class="p-3"><?= esc(Job::statusLabel((string) $job['status'])) ?></td>
                <td class="p-3"><?= esc(format_date($job['created_at'], 'd M Y')) ?></td>
                <td class="p-3 text-right">
                    <?php if (!$is_locked && RBAC::can('jobs.status') && $job['status'] !== 'delivered' && $job['status'] !== 'cancelled'): ?>
                        <form method="post" action="<?= esc(url('shop/jobs/status')) ?>" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $job['id'] ?>">
                            <select name="status" class="input-compact" onchange="this.form.submit()" aria-label="<?= esc(t('job.status')) ?>">
                                <?php foreach (Job::STATUSES as $s): ?><option value="<?= esc($s) ?>"<?= $job['status'] === $s ? ' selected' : '' ?>><?= esc(Job::statusLabel($s)) ?></option><?php endforeach; ?>
                            </select>
                        </form>
                    <?php endif; ?>
                    <a class="link" href="<?= esc(url('shop/receipt', ['id' => $job['id']])) ?>"><?= esc(t('job.receipt')) ?></a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if ($total > $per_page): ?>
    <p class="mt-3 flex gap-3 text-sm">
        <?php if ($page > 1): ?><a class="link" href="<?= esc(url('shop/jobs', array_merge($filters, ['page' => $page - 1]))) ?>"><?= icon('lucide', 'arrow-left', 16) ?> <?= esc(t('nav.back')) ?></a><?php endif; ?>
        <?php if ($total > $page * $per_page): ?><a class="link" href="<?= esc(url('shop/jobs', array_merge($filters, ['page' => $page + 1]))) ?>"><?= esc(t('common.view_all')) ?> <?= icon('lucide', 'arrow-right', 16) ?></a><?php endif; ?>
    </p>
<?php endif; ?>
<?php endif; ?>
