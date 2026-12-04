<?php
/**
 * Meme Studio — template library (M3, FR-TPL-01–04). The 10 categories with
 * ready-made system templates, plus the shop's own templates (private to
 * the shop). A shop can create a template from blank or by copying a system
 * template, edit it, and save it under its own name. "Use" works from here
 * and from a job screen (the use links carry ?customer_id= / ?job_id=):
 * CV designs (cat 3) and document layouts (cat 10) open their owning tool,
 * passport/ID layouts open their tool, other templates open the generic
 * fill form below. Producing an output counts one 'templates' use;
 * browsing, previewing and editing do not.
 */
?>
<?= View::partial('shop/tools/_tool_header', get_defined_vars()) ?>

<?php if ($use_template !== null): ?>
<section class="card mb-4 p-4" id="use-template">
    <h2 class="mb-1 font-semibold"><?= esc(t('tools.templates_use')) ?>: <?= esc($use_template['name'] ?? $use_template['name_en'] ?? '') ?></h2>
    <p class="mb-3 text-xs opacity-70"><?= esc(t('tools.templates_use_hint')) ?></p>
    <form method="post" action="<?= esc(url('shop/tools/templates/export')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="template_id" value="<?= (int) $use_template['id'] ?>">
        <input type="hidden" name="source" value="<?= esc($use_template['source'] ?? 'system') ?>">
        <input type="hidden" name="customer_id" value="<?= esc((string) ($selected_customer_id ?? '')) ?>">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <?php foreach ($use_fields as $field): ?>
                <div>
                    <label class="text-sm font-semibold" for="use-field-<?= esc($field['key']) ?>"><?= esc($field['label']) ?><?= $field['required'] ? ' *' : '' ?></label>
                    <?php if ($field['type'] === 'textarea'): ?>
                        <textarea id="use-field-<?= esc($field['key']) ?>" name="field_<?= esc($field['key']) ?>" rows="3" class="form-input"></textarea>
                    <?php else: ?>
                        <input id="use-field-<?= esc($field['key']) ?>" name="field_<?= esc($field['key']) ?>" type="text" class="form-input">
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <?php if ($use_fields === []): ?>
                <p class="text-sm opacity-70"><?= esc(t('tools.templates_no_fields')) ?></p>
            <?php endif; ?>
        </div>
        <div class="mt-3 border p-3 text-sm" style="background:#fff;color:#1B1713;">
            <?= $use_template['layout_html'] ?>
        </div>
        <button type="submit" class="btn-primary mt-3" <?= (!empty($is_locked) || !empty($is_exhausted)) ? 'disabled' : '' ?>>
            <?= icon('lucide', 'file-down', 20) ?> <?= esc(t('tools.export_pdf')) ?>
        </button>
    </form>
</section>
<?php endif; ?>

<section class="mb-6">
    <h2 class="mb-2 font-semibold"><?= esc(t('tools.templates_categories')) ?></h2>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
        <?php foreach ($categories as $category): ?>
            <?php $catName = current_locale() === 'bn' ? $category['name_bn'] : $category['name_en']; ?>
            <div class="card p-3 text-center text-sm">
                <?= icon($category['icon_library'] ?? 'lucide', $category['icon_name'] ?? 'layout-template', 24, $catName) ?>
                <p class="mt-1 font-semibold"><?= esc($catName) ?></p>
                <p class="text-xs opacity-70"><?= (int) ($counts[(int) $category['id']] ?? 0) ?> <?= esc(t('tools.templates_count')) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="mb-6">
    <h2 class="mb-2 font-semibold"><?= esc(t('tools.templates_system')) ?></h2>
    <?php foreach ($categories as $category): ?>
        <?php $list = $grouped[(int) $category['id']] ?? []; if ($list === []) { continue; } ?>
        <h3 class="mb-2 mt-4 font-semibold"><?= esc(current_locale() === 'bn' ? $category['name_bn'] : $category['name_en']) ?></h3>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <?php foreach ($list as $tpl): ?>
                <article class="card p-4">
                    <h4 class="font-semibold"><?= esc(Template::displayName($tpl)) ?></h4>
                    <p class="text-xs opacity-70"><?= esc(t('tools.templates_paper', ['paper' => $tpl['paper']])) ?></p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a class="btn-secondary" href="<?= esc(url('shop/tools/templates', ['use_system' => (int) $tpl['id']] + ($selected_customer_id ? ['customer_id' => (int) $selected_customer_id] : []))) ?>">
                            <?= esc(t('tools.templates_use')) ?>
                        </a>
                        <form method="post" action="<?= esc(url('shop/tools/templates/copy')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="template_id" value="<?= (int) $tpl['id'] ?>">
                            <button type="submit" class="btn-ghost" <?= !empty($is_locked) ? 'disabled' : '' ?>><?= icon('lucide', 'copy', 16) ?> <?= esc(t('tools.templates_copy')) ?></button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</section>

<section class="mb-6">
    <h2 class="mb-2 font-semibold"><?= esc(t('tools.templates_mine')) ?></h2>
    <?php if ($shop_templates === []): ?>
        <p class="card p-4 text-sm opacity-70"><?= esc(t('tools.templates_mine_empty')) ?></p>
    <?php else: ?>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <?php foreach ($shop_templates as $tpl): ?>
                <article class="card p-4">
                    <h4 class="font-semibold"><?= esc($tpl['name']) ?></h4>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a class="btn-secondary" href="<?= esc(url('shop/tools/templates', ['use_shop' => (int) $tpl['id']] + ($selected_customer_id ? ['customer_id' => (int) $selected_customer_id] : []))) ?>">
                            <?= esc(t('tools.templates_use')) ?>
                        </a>
                        <form method="post" action="<?= esc(url('shop/tools/templates/delete')) ?>" onsubmit="return confirm('<?= esc(t('tools.templates_delete_confirm')) ?>')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $tpl['id'] ?>">
                            <button type="submit" class="btn-ghost"><?= icon('lucide', 'trash-2', 16) ?> <?= esc(t('tools.templates_delete')) ?></button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="card p-4">
    <h2 class="mb-3 font-semibold"><?= esc(t('tools.templates_create')) ?></h2>
    <form method="post" action="<?= esc(url('shop/tools/templates/save')) ?>">
        <?= csrf_field() ?>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <label class="text-sm font-semibold" for="tpl-name"><?= esc(t('tools.templates_name')) ?> *</label>
                <input id="tpl-name" name="name" class="form-input" required>
            </div>
            <div>
                <label class="text-sm font-semibold" for="tpl-category"><?= esc(t('tools.templates_category')) ?></label>
                <select id="tpl-category" name="category_id" class="form-input">
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>"><?= esc(current_locale() === 'bn' ? $category['name_bn'] : $category['name_en']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="text-sm font-semibold" for="tpl-paper"><?= esc(t('tools.docs_paper', ['paper' => 'A4'])) ?></label>
                <select id="tpl-paper" name="paper" class="form-input">
                    <option value="A4">A4</option>
                    <option value="Legal">Legal</option>
                </select>
            </div>
            <div>
                <label class="text-sm font-semibold" for="tpl-fields"><?= esc(t('tools.templates_fields')) ?></label>
                <input id="tpl-fields" name="fields_json" class="form-input" placeholder='[{"key":"name","label_en":"Name","label_bn":"নাম","type":"text","required":true}]'>
            </div>
            <div class="sm:col-span-2">
                <label class="text-sm font-semibold" for="tpl-html"><?= esc(t('tools.templates_html')) ?> *</label>
                <textarea id="tpl-html" name="layout_html" rows="6" class="form-input" required placeholder="<h1>{{name}}</h1>"></textarea>
                <p class="mt-1 text-xs opacity-70"><?= esc(t('tools.templates_html_hint')) ?></p>
            </div>
        </div>
        <button type="submit" class="btn-primary mt-3" <?= !empty($is_locked) ? 'disabled' : '' ?>><?= icon('lucide', 'save', 20) ?> <?= esc(t('form.save')) ?></button>
    </form>
</section>
