<?php
/**
 * Admin announcements (FR-ADMIN-07). $announcements.
 * Active + inside start/end dates => shown on every shop dashboard
 * (read contract: AdminService::activeAnnouncements()).
 */
?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('admin.announcements')) ?></h1>

<form method="post" action="<?= esc(url('admin/announcements/save')) ?>" class="card mb-6 flex flex-col gap-4 p-5">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="0">
    <h2 class="text-lg font-semibold"><?= esc(t('admin.announcement_create')) ?></h2>
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="form-label" for="title_en"><?= esc(t('admin.title_en')) ?> *</label><input class="form-input" id="title_en" name="title_en" type="text" required maxlength="255"></div>
        <div><label class="form-label" for="title_bn"><?= esc(t('admin.title_bn')) ?> *</label><input class="form-input" id="title_bn" name="title_bn" type="text" required maxlength="255"></div>
        <div><label class="form-label" for="body_en"><?= esc(t('admin.body_en')) ?></label><textarea class="form-input" id="body_en" name="body_en" rows="3"></textarea></div>
        <div><label class="form-label" for="body_bn"><?= esc(t('admin.body_bn')) ?></label><textarea class="form-input" id="body_bn" name="body_bn" rows="3"></textarea></div>
        <div><label class="form-label" for="starts_at"><?= esc(t('admin.starts_at')) ?></label><input class="form-input" id="starts_at" name="starts_at" type="datetime-local"></div>
        <div><label class="form-label" for="ends_at"><?= esc(t('admin.ends_at')) ?></label><input class="form-input" id="ends_at" name="ends_at" type="datetime-local"></div>
    </div>
    <div class="flex items-center gap-3">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" checked> <?= esc(t('admin.active')) ?></label>
        <button type="submit" class="btn-primary"><?= esc(t('admin.announcement_post')) ?></button>
    </div>
</form>

<div class="card overflow-x-auto p-2">
    <table class="w-full text-left text-sm">
        <thead><tr><th class="p-2"><?= esc(t('admin.announcement')) ?></th><th class="p-2"><?= esc(t('admin.starts_at')) ?></th><th class="p-2"><?= esc(t('admin.ends_at')) ?></th><th class="p-2"><?= esc(t('admin.status')) ?></th><th class="p-2"></th></tr></thead>
        <tbody>
            <?php foreach ($announcements as $a): ?>
                <tr class="border-t">
                    <td class="p-2"><strong><?= esc($a['title_en']) ?></strong><br><span class="text-xs opacity-70"><?= esc($a['title_bn']) ?><?php if (!empty($a['body_en'])): ?><br><?= esc($a['body_en']) ?><?php endif; ?></span></td>
                    <td class="p-2"><?= esc(format_date($a['starts_at'] ?? null, 'd M Y, h:i A')) ?></td>
                    <td class="p-2"><?= esc(format_date($a['ends_at'] ?? null, 'd M Y, h:i A')) ?></td>
                    <td class="p-2"><?= (int) $a['is_active'] === 1 ? esc(t('admin.active')) : esc(t('admin.inactive')) ?></td>
                    <td class="p-2">
                        <form method="post" action="<?= esc(url('admin/announcements/delete')) ?>" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                            <button type="submit" class="btn-ghost px-3 py-1 text-sm underline" onclick="return confirm('<?= esc(t('admin.confirm_delete_announcement')) ?>')"><?= esc(t('admin.delete')) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($announcements === []): ?>
                <tr><td class="p-4" colspan="5"><?= esc(t('admin.no_announcements')) ?></td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
