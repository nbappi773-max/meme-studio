<?php
/**
 * Admin activity log (FR-ADMIN-06). $entries, $total, $page, $per_page,
 * $q, $action, $actions.
 */
?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('admin.activity_log')) ?></h1>

<form method="get" action="<?= esc(url('admin/activity-log')) ?>" class="card mb-6 flex flex-wrap items-end gap-3 p-4">
    <div class="min-w-48 flex-1">
        <label class="form-label" for="q"><?= esc(t('form.search')) ?></label>
        <input class="form-input" type="search" id="q" name="q" value="<?= esc($q) ?>" placeholder="<?= esc(t('admin.activity_search_hint')) ?>">
    </div>
    <div>
        <label class="form-label" for="action"><?= esc(t('admin.action')) ?></label>
        <select class="form-input" id="action" name="action">
            <option value=""><?= esc(t('admin.all_actions')) ?></option>
            <?php foreach ($actions as $a): ?>
                <option value="<?= esc($a) ?>"<?= $action === $a ? ' selected' : '' ?>><?= esc($a) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn-secondary"><?= esc(t('form.search')) ?></button>
    <a class="btn-ghost underline" href="<?= esc(url('admin/activity-log/export', ['type' => 'shops'])) ?>"><?= icon('lucide', 'download', 20) ?> <?= esc(t('admin.export_shops_csv')) ?></a>
    <a class="btn-ghost underline" href="<?= esc(url('admin/activity-log/export', ['type' => 'payments'])) ?>"><?= icon('lucide', 'download', 20) ?> <?= esc(t('admin.export_payments_csv')) ?></a>
</form>

<p class="mb-3 text-sm opacity-70"><?= esc(t('admin.showing', ['count' => count($entries), 'total' => $total])) ?></p>

<div class="card overflow-x-auto p-2">
    <table class="w-full text-left text-sm">
        <thead><tr><th class="p-2"><?= esc(t('admin.when')) ?></th><th class="p-2"><?= esc(t('admin.actor')) ?></th><th class="p-2"><?= esc(t('admin.action')) ?></th><th class="p-2"><?= esc(t('admin.target')) ?></th><th class="p-2"><?= esc(t('admin.detail')) ?></th><th class="p-2"><?= esc(t('admin.ip')) ?></th></tr></thead>
        <tbody>
            <?php foreach ($entries as $e): ?>
                <tr class="border-t">
                    <td class="p-2 whitespace-nowrap"><?= esc(format_date($e['created_at'], 'd M Y, h:i A')) ?></td>
                    <td class="p-2"><?= esc($e['actor_name'] ?? '—') ?><br><span class="text-xs opacity-70"><?= esc($e['actor_email'] ?? '') ?></span></td>
                    <td class="p-2"><?= esc($e['action']) ?></td>
                    <td class="p-2"><?= esc($e['target_type'] ?? '') ?> #<?= esc((string) ($e['target_id'] ?? '')) ?></td>
                    <td class="p-2"><?= esc($e['detail'] ?? '') ?></td>
                    <td class="p-2"><?= esc($e['ip_address'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($entries === []): ?>
                <tr><td class="p-4" colspan="6"><?= esc(t('admin.no_activity')) ?></td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($total > $per_page): ?>
    <nav class="mt-4 flex gap-2" aria-label="<?= esc(t('admin.pagination')) ?>">
        <?php if ($page > 1): ?><a class="btn-secondary px-3 py-1" href="<?= esc(url('admin/activity-log', ['q' => $q, 'action' => $action, 'page' => $page - 1])) ?>"><?= icon('lucide', 'arrow-left', 16) ?> <?= esc(t('admin.prev')) ?></a><?php endif; ?>
        <?php if ($page * $per_page < $total): ?><a class="btn-secondary px-3 py-1" href="<?= esc(url('admin/activity-log', ['q' => $q, 'action' => $action, 'page' => $page + 1])) ?>"><?= esc(t('admin.next')) ?> <?= icon('lucide', 'arrow-right', 16) ?></a><?php endif; ?>
    </nav>
<?php endif; ?>
