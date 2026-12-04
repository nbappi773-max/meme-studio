<?php
/**
 * Admin dashboard (FR-ADMIN-01). $stats, $from, $to, $newest, $pending.
 */
?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('admin.dashboard')) ?></h1>

<form method="get" action="<?= esc(url('admin/dashboard')) ?>" class="card mb-6 flex flex-wrap items-end gap-3 p-4">
    <div>
        <label class="form-label" for="from"><?= esc(t('admin.from')) ?></label>
        <input class="form-input" type="date" id="from" name="from" value="<?= esc($from) ?>">
    </div>
    <div>
        <label class="form-label" for="to"><?= esc(t('admin.to')) ?></label>
        <input class="form-input" type="date" id="to" name="to" value="<?= esc($to) ?>">
    </div>
    <button type="submit" class="btn-secondary"><?= esc(t('form.search')) ?></button>
</form>

<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <?php $cards = [
        ['admin.stat_total_shops', $stats['total_shops'], 'store', 'admin/shops'],
        ['admin.stat_on_trial', $stats['on_trial'], 'hourglass', 'admin/shops?status=active'],
        ['admin.stat_active_paid', $stats['active_paid'], 'badge-check', 'admin/shops'],
        ['admin.stat_expired', $stats['expired'], 'timer-off', 'admin/shops'],
        ['admin.stat_new_signups', $stats['new_signups'], 'user-plus', 'admin/shops'],
        ['admin.stat_revenue', money($stats['revenue']), 'banknote', 'admin/reports'],
        ['admin.stat_pending_payments', $stats['pending_payments'], 'clock', 'admin/payments'],
        ['admin.stat_banned_suspended', $stats['banned_suspended'], 'ban', 'admin/shops'],
    ]; ?>
    <?php foreach ($cards as [$label, $value, $ic, $link]): ?>
        <a href="<?= esc(url($link)) ?>" class="card block p-4">
            <span class="flex items-center gap-2 text-sm opacity-70"><?= icon('lucide', $ic, 20) ?><?= esc(t($label)) ?></span>
            <span class="mt-1 block text-2xl font-bold"><?= esc((string) $value) ?></span>
        </a>
    <?php endforeach; ?>
</div>

<?php if ($stats['pending_deletion'] > 0): ?>
    <p class="flash flash-warning" role="alert"><?= esc(t('admin.pending_deletion_notice', ['count' => $stats['pending_deletion']])) ?></p>
<?php endif; ?>

<section class="card mb-6 p-5" aria-labelledby="pending-heading">
    <h2 id="pending-heading" class="mb-3 text-lg font-semibold"><?= esc(t('admin.pending_payments_title')) ?> (<?= (int) $stats['pending_payments'] ?>)</h2>
    <?php if ($pending === []): ?>
        <p class="text-sm opacity-70"><?= esc(t('admin.no_pending_payments')) ?></p>
    <?php else: ?>
        <ul class="flex flex-col gap-2 text-sm">
            <?php foreach ($pending as $p): ?>
                <li class="flex flex-wrap items-center justify-between gap-2 border-b pb-2">
                    <span><strong><?= esc($p['shop_name']) ?></strong> · <?= esc($p['plan_name_en'] ?? '') ?> · <?= esc(money($p['amount'])) ?> · <?= esc($p['transaction_id']) ?></span>
                    <a class="btn-secondary px-3 py-1 text-sm" href="<?= esc(url('admin/payments/view', ['id' => $p['id']])) ?>"><?= esc(t('admin.review')) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <p class="mt-3"><a class="font-semibold underline" href="<?= esc(url('admin/payments')) ?>"><?= esc(t('admin.view_payment_queue')) ?></a></p>
</section>

<section class="card p-5" aria-labelledby="newest-heading">
    <h2 id="newest-heading" class="mb-3 text-lg font-semibold"><?= esc(t('admin.newest_shops')) ?></h2>
    <?php if ($newest === []): ?>
        <p class="text-sm opacity-70"><?= esc(t('admin.no_shops_yet')) ?></p>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead><tr><th class="py-2 pr-2"><?= esc(t('admin.shop')) ?></th><th class="py-2 pr-2"><?= esc(t('admin.owner')) ?></th><th class="py-2 pr-2"><?= esc(t('admin.plan')) ?></th><th class="py-2 pr-2"><?= esc(t('admin.status')) ?></th><th class="py-2"><?= esc(t('admin.created')) ?></th></tr></thead>
                <tbody>
                    <?php foreach ($newest as $s): ?>
                        <tr class="border-t">
                            <td class="py-2 pr-2"><a class="font-semibold underline" href="<?= esc(url('admin/shops/view', ['id' => $s['id']])) ?>"><?= esc($s['name']) ?></a></td>
                            <td class="py-2 pr-2"><?= esc($s['owner_name'] ?? '') ?><br><span class="text-xs opacity-70"><?= esc($s['owner_email'] ?? '') ?></span></td>
                            <td class="py-2 pr-2"><?= esc($s['plan_name_en'] ?? '—') ?></td>
                            <td class="py-2 pr-2"><?= esc($s['status']) ?></td>
                            <td class="py-2"><?= esc(format_date($s['created_at'], 'd M Y')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
