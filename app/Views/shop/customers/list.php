<?php /** Customer list + search (FR-CUST-01/06). $customers, $q, $page, $per_page, $total, $is_locked. */ ?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('cust.title')) ?></h1>

<form method="get" action="<?= esc(url('shop/customers')) ?>" class="mb-4 flex flex-col gap-2 sm:flex-row">
    <input type="hidden" name="route" value="shop/customers">
    <label class="sr-only" for="q"><?= esc(t('cust.search_placeholder')) ?></label>
    <input class="form-input flex-1" id="q" name="q" type="search" value="<?= esc($q) ?>" placeholder="<?= esc(t('cust.search_placeholder')) ?>" autocomplete="off">
    <button type="submit" class="btn-primary"><?= icon('lucide', 'search', 20) ?> <?= esc(t('form.search')) ?></button>
    <?php if (!$is_locked && RBAC::can('customers.manage')): ?>
        <a class="btn-secondary" href="<?= esc(url('shop/customers/create')) ?>"><?= icon('lucide', 'user-plus', 20) ?> <?= esc(t('cust.add')) ?></a>
    <?php endif; ?>
</form>

<?php if ($customers === []): ?>
    <div class="card p-6 text-center text-sm opacity-70"><?= esc(t('cust.no_customers')) ?></div>
<?php else: ?>
<div class="card overflow-x-auto">
    <table class="w-full min-w-[640px] text-sm">
        <thead><tr class="border-b text-left">
            <th class="p-3"><?= esc(t('cust.name')) ?></th>
            <th class="p-3"><?= esc(t('cust.mobile')) ?></th>
            <th class="p-3"><?= esc(t('cust.last_job')) ?></th>
            <th class="p-3"><?= esc(t('cust.last_visit')) ?></th>
            <th class="p-3"><?= esc(t('cust.outstanding_due')) ?></th>
            <th class="p-3"></th>
        </tr></thead>
        <tbody>
        <?php foreach ($customers as $c): ?>
            <tr class="border-b last:border-0">
                <td class="p-3 font-semibold"><a class="link" href="<?= esc(url('shop/customers/view', ['id' => $c['id']])) ?>"><?= esc($c['name']) ?></a></td>
                <td class="p-3"><?= esc($c['mobile']) ?></td>
                <td class="p-3"><?= $c['last_job_number'] !== null ? esc($c['last_job_number']) . ' · ' . esc(Job::statusLabel((string) $c['last_job_status'])) : '—' ?></td>
                <td class="p-3"><?= esc(format_date($c['last_visit_at'] ?? null, 'd M Y')) ?></td>
                <td class="p-3"><?= (float) ($c['outstanding_due'] ?? 0) > 0 ? esc(money($c['outstanding_due'])) : '—' ?></td>
                <td class="p-3 text-right">
                    <a class="btn-ghost" href="<?= esc(url('shop/customers/view', ['id' => $c['id']])) ?>" aria-label="<?= esc(t('form.view')) ?>"><?= icon('lucide', 'eye', 20, t('form.view')) ?></a>
                    <?php if (!$is_locked && RBAC::can('customers.manage')): ?>
                        <a class="btn-ghost" href="<?= esc(url('shop/customers/edit', ['id' => $c['id']])) ?>" aria-label="<?= esc(t('form.edit')) ?>"><?= icon('lucide', 'pencil', 20, t('form.edit')) ?></a>
                    <?php endif; ?>
                    <?php if (!$is_locked && RBAC::can('customers.delete')): ?>
                        <form method="post" action="<?= esc(url('shop/customers/delete')) ?>" class="inline" onsubmit="return confirm(<?= esc(json_encode(t('cust.delete_confirm'))) ?>)">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                            <button type="submit" class="btn-ghost" aria-label="<?= esc(t('form.delete')) ?>"><?= icon('lucide', 'trash-2', 20, t('form.delete')) ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if ($total > $per_page): ?>
    <p class="mt-3 flex gap-3 text-sm">
        <?php if ($page > 1): ?><a class="link" href="<?= esc(url('shop/customers', ['q' => $q, 'page' => $page - 1])) ?>"><?= icon('lucide', 'arrow-left', 16) ?> <?= esc(t('nav.back')) ?></a><?php endif; ?>
        <?php if ($total > $page * $per_page): ?><a class="link" href="<?= esc(url('shop/customers', ['q' => $q, 'page' => $page + 1])) ?>"><?= esc(t('common.view_all')) ?> <?= icon('lucide', 'arrow-right', 16) ?></a><?php endif; ?>
    </p>
<?php endif; ?>
<?php endif; ?>
