<?php
/**
 * Admin payment history (FR-ADMIN-04, FR-PAY-03). $payments, $total, $page,
 * $per_page, $status, $q. Rejected submissions stay visible with the reason.
 */
?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('admin.payment_history')) ?></h1>

<form method="get" action="<?= esc(url('admin/payments/history')) ?>" class="card mb-6 flex flex-wrap items-end gap-3 p-4">
    <div>
        <label class="form-label" for="status"><?= esc(t('admin.status')) ?></label>
        <select class="form-input" id="status" name="status">
            <?php foreach (['all', 'pending', 'confirmed', 'rejected'] as $s): ?>
                <option value="<?= esc($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= esc(t('admin.payment_status_' . $s)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="min-w-48 flex-1">
        <label class="form-label" for="q"><?= esc(t('form.search')) ?></label>
        <input class="form-input" type="search" id="q" name="q" value="<?= esc($q) ?>" placeholder="<?= esc(t('admin.payment_search_hint')) ?>">
    </div>
    <button type="submit" class="btn-secondary"><?= esc(t('form.search')) ?></button>
    <a class="btn-ghost underline" href="<?= esc(url('admin/activity-log/export', ['type' => 'payments', 'q' => $q])) ?>"><?= icon('lucide', 'download', 20) ?> <?= esc(t('admin.export_csv')) ?></a>
</form>

<p class="mb-3 text-sm opacity-70"><?= esc(t('admin.showing', ['count' => count($payments), 'total' => $total])) ?></p>

<div class="card overflow-x-auto p-2">
    <table class="w-full text-left text-sm">
        <thead><tr><th class="p-2"><?= esc(t('admin.shop')) ?></th><th class="p-2"><?= esc(t('admin.plan')) ?></th><th class="p-2"><?= esc(t('admin.amount')) ?></th><th class="p-2"><?= esc(t('admin.method')) ?></th><th class="p-2"><?= esc(t('admin.transaction_id')) ?></th><th class="p-2"><?= esc(t('admin.status')) ?></th><th class="p-2"><?= esc(t('admin.submitted_at')) ?></th><th class="p-2"><?= esc(t('admin.verified_at')) ?></th><th class="p-2"></th></tr></thead>
        <tbody>
            <?php foreach ($payments as $p): ?>
                <tr class="border-t">
                    <td class="p-2"><?= esc($p['shop_name']) ?></td>
                    <td class="p-2"><?= esc($p['plan_name_en'] ?? '—') ?> (<?= esc($p['duration'] ?? '') ?>)</td>
                    <td class="p-2"><?= esc(money($p['amount'])) ?></td>
                    <td class="p-2"><?= esc($p['method_label'] ?? $p['method_name'] ?? '—') ?></td>
                    <td class="p-2"><?= esc($p['transaction_id']) ?></td>
                    <td class="p-2"><?= esc($p['status']) ?><?php if ($p['status'] === 'rejected' && !empty($p['rejection_reason'])): ?><br><span class="text-xs opacity-70"><?= esc($p['rejection_reason']) ?></span><?php endif; ?></td>
                    <td class="p-2"><?= esc(format_date($p['created_at'], 'd M Y')) ?></td>
                    <td class="p-2"><?= esc(format_date($p['verified_at'] ?? null, 'd M Y')) ?></td>
                    <td class="p-2"><a class="btn-secondary px-3 py-1 text-sm" href="<?= esc(url('admin/payments/view', ['id' => $p['id']])) ?>"><?= esc(t('admin.view')) ?></a></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($payments === []): ?>
                <tr><td class="p-4" colspan="9"><?= esc(t('admin.no_payments_found')) ?></td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($total > $per_page): ?>
    <nav class="mt-4 flex gap-2" aria-label="<?= esc(t('admin.pagination')) ?>">
        <?php if ($page > 1): ?><a class="btn-secondary px-3 py-1" href="<?= esc(url('admin/payments/history', ['status' => $status, 'q' => $q, 'page' => $page - 1])) ?>"><?= icon('lucide', 'arrow-left', 16) ?> <?= esc(t('admin.prev')) ?></a><?php endif; ?>
        <?php if ($page * $per_page < $total): ?><a class="btn-secondary px-3 py-1" href="<?= esc(url('admin/payments/history', ['status' => $status, 'q' => $q, 'page' => $page + 1])) ?>"><?= esc(t('admin.next')) ?> <?= icon('lucide', 'arrow-right', 16) ?></a><?php endif; ?>
    </nav>
<?php endif; ?>
