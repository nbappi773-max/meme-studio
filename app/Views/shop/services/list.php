<?php /** Services / price list (FR-PRICE-01/02). $services, $seeded, $is_locked. */ ?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('service.title')) ?></h1>
<?php if (!empty($seeded)): ?><div class="flash flash-success" role="status"><?= esc(t('service.seeded', ['count' => $seeded])) ?></div><?php endif; ?>
<?php if (!$is_locked): ?>
    <p class="mb-4"><a class="btn-primary" href="<?= esc(url('shop/services/create')) ?>"><?= icon('lucide', 'plus', 20) ?> <?= esc(t('service.add')) ?></a></p>
<?php endif; ?>
<?php if ($services === []): ?>
    <div class="card p-6 text-center text-sm opacity-70"><?= esc(t('service.no_services')) ?></div>
<?php else: ?>
<div class="card overflow-x-auto">
    <table class="w-full min-w-[480px] text-sm">
        <thead><tr class="border-b text-left"><th class="p-3"><?= esc(t('service.name')) ?></th><th class="p-3"><?= esc(t('service.unit')) ?></th><th class="p-3"><?= esc(t('service.price')) ?></th><th class="p-3"><?= esc(t('service.active')) ?></th><th class="p-3"></th></tr></thead>
        <tbody>
        <?php foreach ($services as $s): ?>
            <tr class="border-b last:border-0">
                <td class="p-3 font-semibold"><?= esc($s['name']) ?></td>
                <td class="p-3"><?= esc($s['unit']) ?></td>
                <td class="p-3"><?= esc(money($s['default_price'])) ?></td>
                <td class="p-3"><?= (int) $s['is_active'] === 1 ? esc(t('staff.active')) : '—' ?></td>
                <td class="p-3 text-right">
                    <?php if (!$is_locked): ?>
                        <a class="btn-ghost" href="<?= esc(url('shop/services/edit', ['id' => $s['id']])) ?>" aria-label="<?= esc(t('form.edit')) ?>"><?= icon('lucide', 'pencil', 20, t('form.edit')) ?></a>
                        <form method="post" action="<?= esc(url('shop/services/delete')) ?>" class="inline" onsubmit="return confirm(<?= esc(json_encode(t('service.delete_confirm'))) ?>)">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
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
