<?php
/**
 * Admin templates list (FR-TPL-01). $templates, $total, $page, $per_page,
 * $category_id, $categories. Includes the category create/edit form.
 */
?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('admin.templates')) ?></h1>
<p class="mb-4"><a class="btn-primary" href="<?= esc(url('admin/templates/create')) ?>"><?= icon('lucide', 'plus', 20) ?> <?= esc(t('admin.template_create')) ?></a></p>

<form method="get" action="<?= esc(url('admin/templates')) ?>" class="card mb-6 flex flex-wrap items-end gap-3 p-4">
    <div>
        <label class="form-label" for="category_id"><?= esc(t('admin.category')) ?></label>
        <select class="form-input" id="category_id" name="category_id" onchange="this.form.submit()">
            <option value="0"><?= esc(t('admin.all_categories')) ?></option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>"<?= $category_id === (int) $c['id'] ? ' selected' : '' ?>><?= esc($c['name_en']) ?> / <?= esc($c['name_bn']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</form>

<div class="card mb-6 overflow-x-auto p-2">
    <table class="w-full text-left text-sm">
        <thead><tr><th class="p-2"><?= esc(t('admin.template')) ?></th><th class="p-2"><?= esc(t('admin.category')) ?></th><th class="p-2"><?= esc(t('admin.status')) ?></th><th class="p-2"></th></tr></thead>
        <tbody>
            <?php foreach ($templates as $tpl): ?>
                <tr class="border-t">
                    <td class="p-2"><strong><?= esc($tpl['name_en']) ?></strong><br><span class="text-xs opacity-70"><?= esc($tpl['name_bn']) ?></span></td>
                    <td class="p-2"><?= esc($tpl['category_name_en']) ?> / <?= esc($tpl['category_name_bn']) ?></td>
                    <td class="p-2"><?= (int) $tpl['is_active'] === 1 ? esc(t('admin.active')) : esc(t('admin.inactive')) ?></td>
                    <td class="p-2 whitespace-nowrap">
                        <a class="btn-secondary px-3 py-1 text-sm" href="<?= esc(url('admin/templates/edit', ['id' => $tpl['id']])) ?>"><?= esc(t('admin.edit')) ?></a>
                        <form method="post" action="<?= esc(url('admin/templates/toggle')) ?>" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $tpl['id'] ?>">
                            <button type="submit" class="btn-ghost px-3 py-1 text-sm underline"><?= (int) $tpl['is_active'] === 1 ? esc(t('admin.deactivate')) : esc(t('admin.activate')) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($templates === []): ?>
                <tr><td class="p-4" colspan="4"><?= esc(t('admin.no_templates_found')) ?></td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($total > $per_page): ?>
    <nav class="mb-6 flex gap-2" aria-label="<?= esc(t('admin.pagination')) ?>">
        <?php if ($page > 1): ?><a class="btn-secondary px-3 py-1" href="<?= esc(url('admin/templates', ['category_id' => $category_id, 'page' => $page - 1])) ?>"><?= icon('lucide', 'arrow-left', 16) ?> <?= esc(t('admin.prev')) ?></a><?php endif; ?>
        <?php if ($page * $per_page < $total): ?><a class="btn-secondary px-3 py-1" href="<?= esc(url('admin/templates', ['category_id' => $category_id, 'page' => $page + 1])) ?>"><?= esc(t('admin.next')) ?> <?= icon('lucide', 'arrow-right', 16) ?></a><?php endif; ?>
    </nav>
<?php endif; ?>

<section class="card p-5" aria-labelledby="cat-heading">
    <h2 id="cat-heading" class="mb-3 text-lg font-semibold"><?= esc(t('admin.categories')) ?></h2>
    <ul class="mb-4 flex flex-col gap-1 text-sm">
        <?php foreach ($categories as $c): ?>
            <li class="flex items-center gap-2"><?= icon($c['icon_library'] === 'fontawesome' ? 'fa' : 'lucide', $c['icon_name'], 16) ?> <?= esc($c['name_en']) ?> / <?= esc($c['name_bn']) ?> — <?= (int) $c['is_active'] === 1 ? esc(t('admin.active')) : esc(t('admin.inactive')) ?> (<?= esc(t('admin.display_order')) ?> <?= (int) $c['display_order'] ?>)</li>
        <?php endforeach; ?>
    </ul>
    <form method="post" action="<?= esc(url('admin/templates/category')) ?>" class="grid gap-4 sm:grid-cols-2">
        <?= csrf_field() ?>
        <input type="hidden" name="category_id" value="0">
        <div><label class="form-label" for="cat-name-en"><?= esc(t('admin.name_en')) ?> *</label><input class="form-input" id="cat-name-en" name="name_en" type="text" required maxlength="100"></div>
        <div><label class="form-label" for="cat-name-bn"><?= esc(t('admin.name_bn')) ?> *</label><input class="form-input" id="cat-name-bn" name="name_bn" type="text" required maxlength="100"></div>
        <div><label class="form-label" for="cat-icon-lib"><?= esc(t('admin.icon_library')) ?></label><select class="form-input" id="cat-icon-lib" name="icon_library"><option value="lucide">Lucide</option><option value="fontawesome">Font Awesome</option></select></div>
        <div><label class="form-label" for="cat-icon"><?= esc(t('admin.icon_name')) ?></label><input class="form-input" id="cat-icon" name="icon_name" type="text" maxlength="100" value="layout-template"></div>
        <div><label class="form-label" for="cat-order"><?= esc(t('admin.display_order')) ?></label><input class="form-input" id="cat-order" name="display_order" type="number" min="0" value="0"></div>
        <div class="flex items-end gap-3">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" checked> <?= esc(t('admin.active')) ?></label>
            <button type="submit" class="btn-primary"><?= esc(t('admin.category_add')) ?></button>
        </div>
    </form>
    <p class="mt-3 text-xs opacity-70"><?= esc(t('admin.category_edit_hint')) ?></p>
</section>
