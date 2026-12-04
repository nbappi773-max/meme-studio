<?php
/**
 * Admin tools registry list (FR-ADMIN-08/09). $tools, $plans.
 * Publishing is immediate via ToolsRegistry; unpublishing never deletes
 * shop data. Link tools are marked as leaving Meme Studio.
 */
?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('admin.tools')) ?></h1>
<p class="mb-4"><a class="btn-primary" href="<?= esc(url('admin/tools/create')) ?>"><?= icon('lucide', 'plus', 20) ?> <?= esc(t('admin.tool_create')) ?></a></p>
<p class="mb-6 text-sm opacity-70"><?= esc(t('admin.tools_hint')) ?></p>

<div class="card overflow-x-auto p-2">
    <table class="w-full text-left text-sm">
        <thead><tr><th class="p-2"><?= esc(t('admin.tool')) ?></th><th class="p-2"><?= esc(t('admin.type')) ?></th><th class="p-2"><?= esc(t('admin.plans')) ?></th><th class="p-2"><?= esc(t('admin.trial')) ?></th><th class="p-2"><?= esc(t('admin.published')) ?></th><th class="p-2"><?= esc(t('admin.display_order')) ?></th><th class="p-2"></th></tr></thead>
        <tbody>
            <?php foreach ($tools as $tool): $planIds = ToolsRegistry::plansFor($tool); ?>
                <tr class="border-t">
                    <td class="p-2">
                        <span class="flex items-center gap-2"><span class="inline-flex"><?= icon($tool['icon_library'] === 'fontawesome' ? 'fa' : 'lucide', $tool['icon_name'], 20) ?></span><strong><?= esc($tool['name_en']) ?></strong></span>
                        <span class="text-xs opacity-70"><?= esc($tool['name_bn']) ?> · <?= esc($tool['key']) ?><br><?= esc($tool['description_en'] ?? '') ?></span>
                        <?php if ($tool['type'] === 'link'): ?><br><span class="text-xs font-semibold"><?= esc(t('admin.link_tool_label')) ?>: <?= esc($tool['link_url'] ?? '') ?> (<?= esc($tool['link_open_mode'] ?? 'new_tab') ?>)</span><?php endif; ?>
                    </td>
                    <td class="p-2"><?= esc($tool['type']) ?></td>
                    <td class="p-2 text-xs"><?php foreach ($plans as $p): ?><?= in_array((int) $p['id'], $planIds, true) ? esc($p['name_en']) . '<br>' : '' ?><?php endforeach; ?></td>
                    <td class="p-2"><?= (int) $tool['trial_available'] === 1 ? esc(t('admin.yes')) : esc(t('admin.no')) ?></td>
                    <td class="p-2"><?= (int) $tool['published'] === 1 ? esc(t('admin.yes')) : esc(t('admin.no')) ?></td>
                    <td class="p-2"><?= (int) $tool['display_order'] ?></td>
                    <td class="p-2 whitespace-nowrap">
                        <a class="btn-secondary px-3 py-1 text-sm" href="<?= esc(url('admin/tools/edit', ['id' => $tool['id']])) ?>"><?= esc(t('admin.edit')) ?></a>
                        <form method="post" action="<?= esc(url('admin/tools/toggle')) ?>" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $tool['id'] ?>">
                            <button type="submit" class="btn-ghost px-3 py-1 text-sm underline"><?= (int) $tool['published'] === 1 ? esc(t('admin.unpublish')) : esc(t('admin.publish')) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
