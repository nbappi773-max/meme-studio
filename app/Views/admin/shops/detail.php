<?php
/**
 * Admin shop detail (FR-ADMIN-02, D14). $shop (with owner/users/
 * subscriptions/payments/notices/counts), $delete_notice_days.
 * Every ban/suspend/delete asks for a reason; deletion needs the shop
 * name typed exactly, and only runs after the scheduled date.
 */
?>
<h1 class="mb-2 text-2xl font-bold"><?= esc($shop['name']) ?></h1>
<p class="mb-6 text-sm opacity-70">
    <?= esc(t('admin.status')) ?>: <strong><?= esc($shop['status']) ?></strong> ·
    <?= esc(t('admin.plan')) ?>: <?= esc($shop['plan_name_en'] ?? '—') ?> ·
    <?= esc(t('admin.owner')) ?>: <?= esc($shop['owner']['name'] ?? '') ?> (<?= esc($shop['owner']['email'] ?? '') ?>)
</p>

<?php if (!empty($shop['delete_scheduled_at'])): ?>
    <div class="flash flash-warning" role="alert">
        <strong><?= esc(t('admin.delete_scheduled_title')) ?></strong><br>
        <?= esc(t('admin.delete_scheduled_body', ['date' => format_date($shop['delete_scheduled_at'], 'd M Y, h:i A'), 'reason' => $shop['delete_reason'] ?? ''])) ?><br>
        <a class="font-semibold underline" href="<?= esc(url('admin/shops/export', ['id' => $shop['id']])) ?>"><?= esc(t('admin.export_shop_data')) ?></a>
    </div>
<?php endif; ?>

<section class="card mb-6 p-5" aria-labelledby="details-heading">
    <h2 id="details-heading" class="mb-3 text-lg font-semibold"><?= esc(t('admin.shop_details')) ?></h2>
    <dl class="grid gap-2 text-sm sm:grid-cols-2">
        <div><dt class="opacity-70"><?= esc(t('auth.mobile')) ?></dt><dd><?= esc($shop['phone'] ?? '—') ?></dd></div>
        <div><dt class="opacity-70"><?= esc(t('admin.address')) ?></dt><dd><?= esc($shop['address'] ?? '—') ?></dd></div>
        <div><dt class="opacity-70"><?= esc(t('admin.trial_ends')) ?></dt><dd><?= esc(format_date($shop['trial_ends_at'] ?? null, 'd M Y')) ?></dd></div>
        <div><dt class="opacity-70"><?= esc(t('admin.subscription_expires')) ?></dt><dd><?= esc(format_date($shop['subscription_expires_at'] ?? null, 'd M Y')) ?></dd></div>
        <div><dt class="opacity-70"><?= esc(t('admin.storage_used')) ?></dt><dd><?= esc(number_format((int) $shop['storage_used_bytes'] / 1048576, 2)) ?> MB</dd></div>
        <div><dt class="opacity-70"><?= esc(t('admin.counts')) ?></dt><dd><?= esc(t('admin.counts_text', ['customers' => $shop['counts']['customers'], 'jobs' => $shop['counts']['jobs'], 'files' => $shop['counts']['files']])) ?></dd></div>
        <div><dt class="opacity-70"><?= esc(t('admin.created')) ?></dt><dd><?= esc(format_date($shop['created_at'], 'd M Y, h:i A')) ?></dd></div>
        <div><dt class="opacity-70"><?= esc(t('admin.users')) ?></dt><dd><?php foreach ($shop['users'] as $u): ?><?= esc($u['name']) ?> (<?= esc($u['role_name']) ?>, <?= esc($u['status']) ?>)<br><?php endforeach; ?></dd></div>
    </dl>
    <p class="mt-4"><a class="btn-secondary px-3 py-1 text-sm" href="<?= esc(url('admin/shops/export', ['id' => $shop['id']])) ?>"><?= icon('lucide', 'download', 16) ?> <?= esc(t('admin.export_shop_data')) ?></a></p>
</section>

<section class="card mb-6 p-5" aria-labelledby="extend-heading">
    <h2 id="extend-heading" class="mb-3 text-lg font-semibold"><?= esc(t('admin.extend_title')) ?></h2>
    <form method="post" action="<?= esc(url('admin/shops/extend')) ?>" class="flex flex-wrap items-end gap-3">
        <?= csrf_field() ?>
        <input type="hidden" name="shop_id" value="<?= (int) $shop['id'] ?>">
        <div>
            <label class="form-label" for="kind"><?= esc(t('admin.extend_kind')) ?></label>
            <select class="form-input" id="kind" name="kind"><option value="trial"><?= esc(t('admin.extend_trial')) ?></option><option value="paid"><?= esc(t('admin.extend_paid')) ?></option></select>
        </div>
        <div>
            <label class="form-label" for="days"><?= esc(t('admin.extend_days')) ?></label>
            <input class="form-input" type="number" id="days" name="days" min="1" max="3650" value="7" required>
        </div>
        <div class="min-w-48 flex-1">
            <label class="form-label" for="extend-reason"><?= esc(t('admin.reason')) ?> *</label>
            <input class="form-input" type="text" id="extend-reason" name="reason" required maxlength="500">
        </div>
        <button type="submit" class="btn-primary"><?= esc(t('admin.extend_button')) ?></button>
    </form>
</section>

<section class="card mb-6 p-5" aria-labelledby="moderate-heading">
    <h2 id="moderate-heading" class="mb-3 text-lg font-semibold"><?= esc(t('admin.moderate_title')) ?></h2>
    <p class="mb-3 text-sm opacity-70"><?= esc(t('admin.moderate_hint')) ?></p>
    <form method="post" action="<?= esc(url('admin/shops/moderate')) ?>" class="flex flex-wrap items-end gap-3">
        <?= csrf_field() ?>
        <input type="hidden" name="shop_id" value="<?= (int) $shop['id'] ?>">
        <div class="min-w-48 flex-1">
            <label class="form-label" for="moderate-reason"><?= esc(t('admin.reason')) ?> *</label>
            <input class="form-input" type="text" id="moderate-reason" name="reason" required maxlength="500" placeholder="<?= esc(t('admin.reason_placeholder')) ?>">
        </div>
        <button type="submit" name="action" value="suspend" class="btn-secondary"><?= esc(t('admin.suspend')) ?></button>
        <button type="submit" name="action" value="ban" class="btn-secondary" onclick="return confirm('<?= esc(t('admin.confirm_ban')) ?>')"><?= esc(t('admin.ban')) ?></button>
        <button type="submit" name="action" value="reactivate" class="btn-primary"><?= esc(t('admin.reactivate')) ?></button>
    </form>
</section>

<section class="card mb-6 p-5" aria-labelledby="delete-heading">
    <h2 id="delete-heading" class="mb-3 text-lg font-semibold"><?= esc(t('admin.delete_title')) ?></h2>
    <p class="mb-3 text-sm opacity-70"><?= esc(t('admin.delete_hint', ['days' => $delete_notice_days])) ?></p>
    <?php if (empty($shop['delete_scheduled_at'])): ?>
        <form method="post" action="<?= esc(url('admin/shops/schedule-delete')) ?>" class="flex flex-wrap items-end gap-3">
            <?= csrf_field() ?>
            <input type="hidden" name="shop_id" value="<?= (int) $shop['id'] ?>">
            <div class="min-w-48 flex-1">
                <label class="form-label" for="delete-reason"><?= esc(t('admin.reason')) ?> *</label>
                <input class="form-input" type="text" id="delete-reason" name="reason" required maxlength="500">
            </div>
            <button type="submit" class="btn-secondary" onclick="return confirm('<?= esc(t('admin.confirm_delete_notice')) ?>')"><?= esc(t('admin.schedule_delete')) ?></button>
        </form>
    <?php else: ?>
        <form method="post" action="<?= esc(url('admin/shops/cancel-delete')) ?>" class="mb-4 flex flex-wrap items-end gap-3">
            <?= csrf_field() ?>
            <input type="hidden" name="shop_id" value="<?= (int) $shop['id'] ?>">
            <div class="min-w-48 flex-1">
                <label class="form-label" for="cancel-reason"><?= esc(t('admin.reason')) ?></label>
                <input class="form-input" type="text" id="cancel-reason" name="reason" maxlength="500">
            </div>
            <button type="submit" class="btn-primary"><?= esc(t('admin.cancel_delete')) ?></button>
        </form>
        <form method="post" action="<?= esc(url('admin/shops/delete')) ?>" class="flex flex-wrap items-end gap-3">
            <?= csrf_field() ?>
            <input type="hidden" name="shop_id" value="<?= (int) $shop['id'] ?>">
            <div class="min-w-48 flex-1">
                <label class="form-label" for="confirm-name"><?= esc(t('admin.type_shop_name', ['name' => $shop['name']])) ?> *</label>
                <input class="form-input" type="text" id="confirm-name" name="confirm_name" required autocomplete="off">
            </div>
            <button type="submit" class="btn-secondary" onclick="return confirm('<?= esc(t('admin.confirm_delete_final')) ?>')"><?= esc(t('admin.delete_now')) ?></button>
        </form>
    <?php endif; ?>
</section>

<section class="card mb-6 p-5" aria-labelledby="subs-heading">
    <h2 id="subs-heading" class="mb-3 text-lg font-semibold"><?= esc(t('admin.subscriptions')) ?></h2>
    <?php if ($shop['subscriptions'] === []): ?><p class="text-sm opacity-70"><?= esc(t('admin.no_subscriptions')) ?></p>
    <?php else: ?>
        <ul class="flex flex-col gap-1 text-sm"><?php foreach ($shop['subscriptions'] as $sub): ?><li><?= esc($sub['plan_name_en']) ?> · <?= esc($sub['duration']) ?> · <?= esc(money($sub['amount'])) ?> · <?= esc($sub['status']) ?> · <?= esc(format_date($sub['starts_at'], 'd M Y')) ?> → <?= esc(format_date($sub['expires_at'], 'd M Y')) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
</section>

<section class="card mb-6 p-5" aria-labelledby="payments-heading">
    <h2 id="payments-heading" class="mb-3 text-lg font-semibold"><?= esc(t('admin.payments')) ?></h2>
    <?php if ($shop['payments'] === []): ?><p class="text-sm opacity-70"><?= esc(t('admin.no_payments')) ?></p>
    <?php else: ?>
        <ul class="flex flex-col gap-1 text-sm"><?php foreach ($shop['payments'] as $p): ?><li><a class="underline" href="<?= esc(url('admin/payments/view', ['id' => $p['id']])) ?>"><?= esc($p['transaction_id']) ?></a> · <?= esc(money($p['amount'])) ?> · <?= esc($p['status']) ?> · <?= esc(format_date($p['created_at'], 'd M Y')) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
</section>

<section class="card p-5" aria-labelledby="notices-heading">
    <h2 id="notices-heading" class="mb-3 text-lg font-semibold"><?= esc(t('admin.notices')) ?></h2>
    <?php if ($shop['notices'] === []): ?><p class="text-sm opacity-70"><?= esc(t('admin.no_notices')) ?></p>
    <?php else: ?>
        <ul class="flex flex-col gap-2 text-sm"><?php foreach ($shop['notices'] as $n): ?><li class="border-b pb-2"><strong><?= esc($n['title']) ?></strong> (<?= esc($n['type']) ?>) — <?= esc(format_date($n['created_at'], 'd M Y')) ?><br><?= esc($n['body']) ?><?php if (!empty($n['reason'])): ?><br><span class="opacity-70"><?= esc(t('admin.reason')) ?>: <?= esc($n['reason']) ?></span><?php endif; ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
</section>

<p class="mt-6"><a class="underline" href="<?= esc(url('admin/shops')) ?>"><?= icon('lucide', 'arrow-left', 16) ?> <?= esc(t('nav.back')) ?></a></p>
