<?php
/**
 * Admin payment queue (FR-ADMIN-04, FR-PAY-03). $payments, $total, $page,
 * $per_page, $status, $q, $pending_count. When $detail is set, the single
 * payment is shown with its duplicate warning + confirm/reject forms.
 */
?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(isset($detail) ? t('admin.payment_detail') : t('admin.payments')) ?></h1>

<?php if (isset($detail)): ?>
    <?php $p = $detail; ?>
    <section class="card mb-6 p-5" aria-labelledby="detail-heading">
        <h2 id="detail-heading" class="mb-3 text-lg font-semibold"><?= esc($p['shop_name']) ?> — <?= esc(money($p['amount'])) ?></h2>
        <dl class="grid gap-2 text-sm sm:grid-cols-2">
            <div><dt class="opacity-70"><?= esc(t('admin.plan')) ?></dt><dd><?= esc($p['plan_name_en'] ?? '—') ?> (<?= esc($p['duration'] ?? '') ?>)</dd></div>
            <div><dt class="opacity-70"><?= esc(t('admin.method')) ?></dt><dd><?= esc($p['method_label'] ?? $p['method_name'] ?? '—') ?></dd></div>
            <div><dt class="opacity-70"><?= esc(t('admin.sender_number')) ?></dt><dd><?= esc($p['sender_number']) ?></dd></div>
            <div><dt class="opacity-70"><?= esc(t('admin.transaction_id')) ?></dt><dd><?= esc($p['transaction_id']) ?></dd></div>
            <div><dt class="opacity-70"><?= esc(t('admin.status')) ?></dt><dd><?= esc($p['status']) ?></dd></div>
            <div><dt class="opacity-70"><?= esc(t('admin.submitted_at')) ?></dt><dd><?= esc(format_date($p['created_at'], 'd M Y, h:i A')) ?></dd></div>
            <?php if (!empty($p['rejection_reason'])): ?><div><dt class="opacity-70"><?= esc(t('admin.rejection_reason')) ?></dt><dd><?= esc($p['rejection_reason']) ?></dd></div><?php endif; ?>
            <div><dt class="opacity-70"><?= esc(t('admin.shop')) ?></dt><dd><a class="underline" href="<?= esc(url('admin/shops/view', ['id' => $p['shop_id']])) ?>"><?= esc($p['shop_name']) ?></a></dd></div>
        </dl>
        <?php if ($p['duplicates']['count'] > 0): ?>
            <div class="flash flash-warning mt-4" role="alert">
                <strong><?= esc(t('admin.duplicate_warning', ['count' => $p['duplicates']['count'], 'confirmed' => $p['duplicates']['confirmed']])) ?></strong><br>
                <?= esc(t('admin.duplicate_hint')) ?>
            </div>
        <?php endif; ?>
        <?php if ($p['status'] === 'pending'): ?>
            <div class="mt-4 flex flex-wrap gap-3">
                <form method="post" action="<?= esc(url('admin/payments/confirm')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                    <button type="submit" class="btn-primary" onclick="return confirm('<?= esc(t('admin.confirm_confirm_payment')) ?>')"><?= esc(t('admin.confirm_payment')) ?></button>
                </form>
                <form method="post" action="<?= esc(url('admin/payments/reject')) ?>" class="flex flex-wrap items-end gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                    <input class="form-input min-w-48" type="text" name="reason" required maxlength="500" placeholder="<?= esc(t('admin.reject_reason_placeholder')) ?>">
                    <button type="submit" class="btn-secondary"><?= esc(t('admin.reject_payment')) ?></button>
                </form>
            </div>
        <?php endif; ?>
    </section>
    <p class="mb-6"><a class="underline" href="<?= esc(url('admin/payments')) ?>"><?= icon('lucide', 'arrow-left', 16) ?> <?= esc(t('admin.view_payment_queue')) ?></a></p>
<?php endif; ?>

<form method="get" action="<?= esc(url('admin/payments')) ?>" class="card mb-6 flex flex-wrap items-end gap-3 p-4">
    <div>
        <label class="form-label" for="status"><?= esc(t('admin.status')) ?></label>
        <select class="form-input" id="status" name="status">
            <?php foreach (['pending', 'confirmed', 'rejected', 'all'] as $s): ?>
                <option value="<?= esc($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= esc(t('admin.payment_status_' . $s)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="min-w-48 flex-1">
        <label class="form-label" for="q"><?= esc(t('form.search')) ?></label>
        <input class="form-input" type="search" id="q" name="q" value="<?= esc($q) ?>" placeholder="<?= esc(t('admin.payment_search_hint')) ?>">
    </div>
    <button type="submit" class="btn-secondary"><?= esc(t('form.search')) ?></button>
    <a class="btn-ghost underline" href="<?= esc(url('admin/payments/history')) ?>"><?= esc(t('admin.payment_history')) ?></a>
</form>

<p class="mb-3 text-sm opacity-70"><?= esc(t('admin.pending_count_text', ['count' => $pending_count])) ?> · <?= esc(t('admin.showing', ['count' => count($payments), 'total' => $total])) ?></p>

<div class="card overflow-x-auto p-2">
    <table class="w-full text-left text-sm">
        <thead><tr><th class="p-2"><?= esc(t('admin.shop')) ?></th><th class="p-2"><?= esc(t('admin.plan')) ?></th><th class="p-2"><?= esc(t('admin.amount')) ?></th><th class="p-2"><?= esc(t('admin.method')) ?></th><th class="p-2"><?= esc(t('admin.sender_number')) ?></th><th class="p-2"><?= esc(t('admin.transaction_id')) ?></th><th class="p-2"><?= esc(t('admin.status')) ?></th><th class="p-2"><?= esc(t('admin.submitted_at')) ?></th><th class="p-2"></th></tr></thead>
        <tbody>
            <?php foreach ($payments as $p): ?>
                <tr class="border-t">
                    <td class="p-2"><a class="font-semibold underline" href="<?= esc(url('admin/shops/view', ['id' => $p['shop_id']])) ?>"><?= esc($p['shop_name']) ?></a></td>
                    <td class="p-2"><?= esc($p['plan_name_en'] ?? '—') ?><br><span class="text-xs opacity-70"><?= esc($p['duration'] ?? '') ?></span></td>
                    <td class="p-2"><?= esc(money($p['amount'])) ?></td>
                    <td class="p-2"><?= esc($p['method_label'] ?? $p['method_name'] ?? '—') ?></td>
                    <td class="p-2"><?= esc($p['sender_number']) ?></td>
                    <td class="p-2"><?= esc($p['transaction_id']) ?><?php if (!empty($p['duplicate']['count'])): ?><br><span class="text-xs font-semibold text-orange-600"><?= esc(t('admin.possible_duplicate')) ?></span><?php endif; ?></td>
                    <td class="p-2"><?= esc($p['status']) ?><?php if ($p['status'] === 'rejected' && !empty($p['rejection_reason'])): ?><br><span class="text-xs opacity-70"><?= esc($p['rejection_reason']) ?></span><?php endif; ?></td>
                    <td class="p-2"><?= esc(format_date($p['created_at'], 'd M Y')) ?></td>
                    <td class="p-2"><a class="btn-secondary px-3 py-1 text-sm" href="<?= esc(url('admin/payments/view', ['id' => $p['id']])) ?>"><?= esc(t('admin.review')) ?></a></td>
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
        <?php if ($page > 1): ?><a class="btn-secondary px-3 py-1" href="<?= esc(url('admin/payments', ['status' => $status, 'q' => $q, 'page' => $page - 1])) ?>"><?= icon('lucide', 'arrow-left', 16) ?> <?= esc(t('admin.prev')) ?></a><?php endif; ?>
        <?php if ($page * $per_page < $total): ?><a class="btn-secondary px-3 py-1" href="<?= esc(url('admin/payments', ['status' => $status, 'q' => $q, 'page' => $page + 1])) ?>"><?= esc(t('admin.next')) ?> <?= icon('lucide', 'arrow-right', 16) ?></a><?php endif; ?>
    </nav>
<?php endif; ?>
