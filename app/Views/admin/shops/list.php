<?php
/**
 * Admin shops list (FR-ADMIN-02, FR-ADMIN-06 export).
 * $shops, $total, $page, $per_page, $q, $status, $plan_id, $plans.
 */
?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('admin.shops')) ?></h1>

<form method="get" action="<?= esc(url('admin/shops')) ?>" class="card mb-6 flex flex-wrap items-end gap-3 p-4">
    <div class="min-w-48 flex-1">
        <label class="form-label" for="q"><?= esc(t('form.search')) ?></label>
        <input class="form-input" type="search" id="q" name="q" value="<?= esc($q) ?>" placeholder="<?= esc(t('admin.shop_search_hint')) ?>">
    </div>
    <div>
        <label class="form-label" for="status"><?= esc(t('admin.status')) ?></label>
        <select class="form-input" id="status" name="status">
            <option value=""><?= esc(t('admin.all_statuses')) ?></option>
            <?php foreach (['active', 'suspended', 'banned'] as $s): ?>
                <option value="<?= esc($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= esc($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="form-label" for="plan_id"><?= esc(t('admin.plan')) ?></label>
        <select class="form-input" id="plan_id" name="plan_id">
            <option value="0"><?= esc(t('admin.all_plans')) ?></option>
            <?php foreach ($plans as $p): ?>
                <option value="<?= (int) $p['id'] ?>"<?= $plan_id === (int) $p['id'] ? ' selected' : '' ?>><?= esc($p['name_en']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn-secondary"><?= esc(t('form.search')) ?></button>
    <a class="btn-ghost underline" href="<?= esc(url('admin/activity-log/export', ['type' => 'shops', 'q' => $q])) ?>"><?= icon('lucide', 'download', 20) ?> <?= esc(t('admin.export_csv')) ?></a>
</form>

<p class="mb-3 text-sm opacity-70"><?= esc(t('admin.showing', ['count' => count($shops), 'total' => $total])) ?></p>

<div class="card overflow-x-auto p-2">
    <table class="w-full text-left text-sm">
        <thead><tr><th class="p-2"><?= esc(t('admin.shop')) ?></th><th class="p-2"><?= esc(t('admin.owner')) ?></th><th class="p-2"><?= esc(t('admin.plan')) ?></th><th class="p-2"><?= esc(t('admin.status')) ?></th><th class="p-2"><?= esc(t('admin.expiry')) ?></th><th class="p-2"><?= esc(t('admin.created')) ?></th><th class="p-2"></th></tr></thead>
        <tbody>
            <?php foreach ($shops as $s): ?>
                <tr class="border-t">
                    <td class="p-2"><a class="font-semibold underline" href="<?= esc(url('admin/shops/view', ['id' => $s['id']])) ?>"><?= esc($s['name']) ?></a><?php if (!empty($s['delete_scheduled_at'])): ?><br><span class="text-xs font-semibold text-orange-600"><?= esc(t('admin.delete_scheduled_short', ['date' => format_date($s['delete_scheduled_at'], 'd M Y')])) ?></span><?php endif; ?></td>
                    <td class="p-2"><?= esc($s['owner_name'] ?? '') ?><br><span class="text-xs opacity-70"><?= esc($s['owner_email'] ?? '') ?></span></td>
                    <td class="p-2"><?= esc($s['plan_name_en'] ?? '—') ?></td>
                    <td class="p-2"><?= esc($s['status']) ?></td>
                    <td class="p-2"><?= esc(format_date($s['subscription_expires_at'] ?? $s['trial_ends_at'] ?? null, 'd M Y')) ?></td>
                    <td class="p-2"><?= esc(format_date($s['created_at'], 'd M Y')) ?></td>
                    <td class="p-2"><a class="btn-secondary px-3 py-1 text-sm" href="<?= esc(url('admin/shops/view', ['id' => $s['id']])) ?>"><?= esc(t('admin.view')) ?></a></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($shops === []): ?>
                <tr><td class="p-4" colspan="7"><?= esc(t('admin.no_shops_found')) ?></td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($total > $per_page): ?>
    <nav class="mt-4 flex gap-2" aria-label="<?= esc(t('admin.pagination')) ?>">
        <?php if ($page > 1): ?><a class="btn-secondary px-3 py-1" href="<?= esc(url('admin/shops', ['q' => $q, 'status' => $status, 'plan_id' => $plan_id, 'page' => $page - 1])) ?>"><?= icon('lucide', 'arrow-left', 16) ?> <?= esc(t('admin.prev')) ?></a><?php endif; ?>
        <?php if ($page * $per_page < $total): ?><a class="btn-secondary px-3 py-1" href="<?= esc(url('admin/shops', ['q' => $q, 'status' => $status, 'plan_id' => $plan_id, 'page' => $page + 1])) ?>"><?= esc(t('admin.next')) ?> <?= icon('lucide', 'arrow-right', 16) ?></a><?php endif; ?>
    </nav>
<?php endif; ?>
