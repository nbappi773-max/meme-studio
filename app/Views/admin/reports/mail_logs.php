<?php
/**
 * Admin mail logs (FR-MAIL-03). $logs, $total, $page, $per_page, $status.
 * Failed sends show the recipient + the error so a broken SMTP setup is
 * spotted early. Every email event also exists as an in-app notice
 * (FR-MAIL-02), so a failed email never hides the event from the shop.
 */
?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('admin.mail_logs')) ?></h1>

<form method="get" action="<?= esc(url('admin/reports/mail-logs')) ?>" class="card mb-6 flex flex-wrap items-end gap-3 p-4">
    <div>
        <label class="form-label" for="status"><?= esc(t('admin.status')) ?></label>
        <select class="form-input" id="status" name="status">
            <?php foreach (['error', 'sent', 'all'] as $s): ?>
                <option value="<?= esc($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= esc(t('admin.mail_status_' . $s)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn-secondary"><?= esc(t('form.search')) ?></button>
    <a class="btn-ghost underline" href="<?= esc(url('admin/settings', ['tab' => 'email'])) ?>"><?= esc(t('admin.settings_tab_email')) ?></a>
</form>

<p class="mb-3 text-sm opacity-70"><?= esc(t('admin.showing', ['count' => count($logs), 'total' => $total])) ?></p>

<div class="card overflow-x-auto p-2">
    <table class="w-full text-left text-sm">
        <thead><tr><th class="p-2"><?= esc(t('admin.when')) ?></th><th class="p-2"><?= esc(t('admin.recipient')) ?></th><th class="p-2"><?= esc(t('admin.shop')) ?></th><th class="p-2"><?= esc(t('admin.template')) ?></th><th class="p-2"><?= esc(t('admin.status')) ?></th><th class="p-2"><?= esc(t('admin.error')) ?></th></tr></thead>
        <tbody>
            <?php foreach ($logs as $l): ?>
                <tr class="border-t">
                    <td class="p-2 whitespace-nowrap"><?= esc(format_date($l['created_at'], 'd M Y, h:i A')) ?></td>
                    <td class="p-2"><?= esc($l['recipient']) ?></td>
                    <td class="p-2"><?= esc($l['shop_name'] ?? '—') ?></td>
                    <td class="p-2"><?= esc($l['template_key']) ?></td>
                    <td class="p-2"><?= esc($l['status']) ?></td>
                    <td class="p-2"><?= esc($l['error_message'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($logs === []): ?>
                <tr><td class="p-4" colspan="6"><?= esc(t('admin.no_mail_logs')) ?></td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($total > $per_page): ?>
    <nav class="mt-4 flex gap-2" aria-label="<?= esc(t('admin.pagination')) ?>">
        <?php if ($page > 1): ?><a class="btn-secondary px-3 py-1" href="<?= esc(url('admin/reports/mail-logs', ['status' => $status, 'page' => $page - 1])) ?>"><?= icon('lucide', 'arrow-left', 16) ?> <?= esc(t('admin.prev')) ?></a><?php endif; ?>
        <?php if ($page * $per_page < $total): ?><a class="btn-secondary px-3 py-1" href="<?= esc(url('admin/reports/mail-logs', ['status' => $status, 'page' => $page + 1])) ?>"><?= esc(t('admin.next')) ?> <?= icon('lucide', 'arrow-right', 16) ?></a><?php endif; ?>
    </nav>
<?php endif; ?>
