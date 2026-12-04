<?php
/**
 * Admin plans list (FR-ADMIN-03). $plans, $shops_per_plan.
 */
?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('admin.plans')) ?></h1>
<p class="mb-4"><a class="btn-primary" href="<?= esc(url('admin/plans/create')) ?>"><?= icon('lucide', 'plus', 20) ?> <?= esc(t('admin.plan_create')) ?></a></p>

<div class="card overflow-x-auto p-2">
    <table class="w-full text-left text-sm">
        <thead><tr><th class="p-2"><?= esc(t('admin.plan')) ?></th><th class="p-2"><?= esc(t('admin.price_6mo')) ?></th><th class="p-2"><?= esc(t('admin.price_1yr')) ?></th><th class="p-2"><?= esc(t('admin.limits')) ?></th><th class="p-2"><?= esc(t('admin.shops_on_plan')) ?></th><th class="p-2"><?= esc(t('admin.status')) ?></th><th class="p-2"></th></tr></thead>
        <tbody>
            <?php foreach ($plans as $p): $features = json_decode((string) ($p['features'] ?? '{}'), true) ?: []; ?>
                <tr class="border-t">
                    <td class="p-2"><strong><?= esc($p['name_en']) ?></strong> / <?= esc($p['name_bn']) ?><br><span class="text-xs opacity-70"><?= esc($p['slug']) ?> · <?= esc($p['support_level'] ?? '') ?></span></td>
                    <td class="p-2"><?= esc(money($p['price_6mo'])) ?></td>
                    <td class="p-2"><?= esc(money($p['price_1yr'])) ?> <span class="text-xs opacity-70">(<?= (int) $p['discount_percent'] ?>%)</span></td>
                    <td class="p-2 text-xs"><?= esc(t('admin.limits_text', ['staff' => $p['max_staff'], 'storage' => $p['max_storage_gb'], 'jobs' => $p['max_jobs_per_month'] == 0 ? '∞' : $p['max_jobs_per_month'], 'customers' => $p['max_customers'] == 0 ? '∞' : $p['max_customers']])) ?><br><?= esc(implode(', ', array_keys(array_filter($features)))) ?></td>
                    <td class="p-2"><?= (int) ($shops_per_plan[(int) $p['id']] ?? 0) ?></td>
                    <td class="p-2"><?= (int) $p['is_active'] === 1 ? esc(t('admin.active')) : esc(t('admin.inactive')) ?></td>
                    <td class="p-2 whitespace-nowrap">
                        <a class="btn-secondary px-3 py-1 text-sm" href="<?= esc(url('admin/plans/edit', ['id' => $p['id']])) ?>"><?= esc(t('admin.edit')) ?></a>
                        <form method="post" action="<?= esc(url('admin/plans/toggle')) ?>" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <button type="submit" class="btn-ghost px-3 py-1 text-sm underline"><?= (int) $p['is_active'] === 1 ? esc(t('admin.deactivate')) : esc(t('admin.activate')) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p class="mt-4 text-sm opacity-70"><?= esc(t('admin.plan_deactivate_hint')) ?></p>
