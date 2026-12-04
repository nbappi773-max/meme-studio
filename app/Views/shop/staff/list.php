<?php /** Staff list (PRD §6.2). $staff, $staff_limit, $is_locked. Owner-only. */ ?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('staff.title')) ?></h1>
<p class="mb-4 text-sm opacity-70"><?= esc(t('staff.limit', ['used' => count($staff), 'limit' => $staff_limit])) ?></p>
<?php if (!$is_locked && count($staff) < $staff_limit): ?>
    <p class="mb-4"><a class="btn-primary" href="<?= esc(url('shop/staff/create')) ?>"><?= icon('lucide', 'user-plus', 20) ?> <?= esc(t('staff.add')) ?></a></p>
<?php endif; ?>
<?php if ($staff === []): ?>
    <div class="card p-6 text-center text-sm opacity-70"><?= esc(t('staff.no_staff')) ?></div>
<?php else: ?>
<div class="card overflow-x-auto">
    <table class="w-full min-w-[480px] text-sm">
        <thead><tr class="border-b text-left"><th class="p-3"><?= esc(t('staff.name')) ?></th><th class="p-3"><?= esc(t('staff.mobile')) ?></th><th class="p-3"><?= esc(t('staff.email')) ?></th><th class="p-3"><?= esc(t('staff.status')) ?></th><th class="p-3"></th></tr></thead>
        <tbody>
        <?php foreach ($staff as $m): ?>
            <tr class="border-b last:border-0">
                <td class="p-3 font-semibold"><?= esc($m['name']) ?></td>
                <td class="p-3"><?= esc($m['mobile']) ?></td>
                <td class="p-3"><?= esc($m['email']) ?></td>
                <td class="p-3"><?= esc($m['status'] === 'active' ? t('staff.active') : t('staff.suspended')) ?></td>
                <td class="p-3 text-right">
                    <?php if (!$is_locked): ?>
                        <a class="btn-ghost" href="<?= esc(url('shop/staff/edit', ['id' => $m['id']])) ?>" aria-label="<?= esc(t('form.edit')) ?>"><?= icon('lucide', 'pencil', 20, t('form.edit')) ?></a>
                        <form method="post" action="<?= esc(url('shop/staff/delete')) ?>" class="inline" onsubmit="return confirm(<?= esc(json_encode(t('staff.delete_confirm'))) ?>)">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                            <button type="submit" class="btn-ghost" aria-label="<?= esc(t('form.delete')) ?>"><?= icon('lucide', 'trash-2', 20, t('form.delete')) ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
