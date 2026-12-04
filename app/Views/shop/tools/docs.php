<?php
/**
 * Meme Studio — ready-made documents (M3, FR-TOOL-08/09). Types come from
 * template category 10 — never a hard-coded list. Simple form from the
 * template's field definitions, live preview, print-ready PDF on the
 * template's paper size. Filled data + finished document save to the
 * customer workspace for correction and reprinting.
 */
?>
<form method="post" action="<?= esc(url('shop/tools/docs/export')) ?>" id="docs-form">
<?= csrf_field() ?>
<?= View::partial('shop/tools/_tool_header', get_defined_vars()) ?>

<div class="mb-4 flex flex-wrap gap-2" role="tablist" aria-label="<?= esc(t('tools.docs_title')) ?>">
    <?php foreach ($types as $type): ?>
        <a href="<?= esc(url('shop/tools/docs', ['template_id' => (int) $type['id']])) ?>"
           class="btn-secondary<?= $selected !== null && (int) $type['id'] === (int) $selected['id'] ? ' cv-design-active' : '' ?>"
           role="tab" aria-selected="<?= $selected !== null && (int) $type['id'] === (int) $selected['id'] ? 'true' : 'false' ?>">
            <?= esc(Template::displayName($type)) ?>
        </a>
    <?php endforeach; ?>
</div>

<?php if ($selected !== null): ?>
<input type="hidden" name="template_id" value="<?= (int) $selected['id'] ?>">
<div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
    <section class="card p-4">
        <h2 class="mb-1 font-semibold"><?= esc(Template::displayName($selected)) ?></h2>
        <p class="mb-3 text-xs opacity-70"><?= esc(t('tools.docs_paper', ['paper' => $selected['paper']])) ?></p>
        <div class="grid grid-cols-1 gap-3">
            <?php foreach ($fields as $field): ?>
                <div>
                    <label class="text-sm font-semibold" for="docs-field-<?= esc($field['key']) ?>">
                        <?= esc($field['label']) ?><?= $field['required'] ? ' *' : '' ?>
                    </label>
                    <?php if ($field['type'] === 'textarea'): ?>
                        <textarea id="docs-field-<?= esc($field['key']) ?>" name="field_<?= esc($field['key']) ?>" rows="3" class="form-input docs-field" data-key="<?= esc($field['key']) ?>"<?= $field['required'] ? ' required' : '' ?>><?= esc(old('field_' . $field['key'])) ?></textarea>
                    <?php elseif ($field['type'] === 'select'): ?>
                        <select id="docs-field-<?= esc($field['key']) ?>" name="field_<?= esc($field['key']) ?>" class="form-input docs-field" data-key="<?= esc($field['key']) ?>"<?= $field['required'] ? ' required' : '' ?>>
                            <?php foreach ($field['options'] as $opt): ?>
                                <option value="<?= esc($opt) ?>"><?= esc($opt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input id="docs-field-<?= esc($field['key']) ?>" name="field_<?= esc($field['key']) ?>" type="<?= $field['type'] === 'date' ? 'date' : 'text' ?>" class="form-input docs-field" data-key="<?= esc($field['key']) ?>"<?= $field['required'] ? ' required' : '' ?> value="<?= esc(old('field_' . $field['key'])) ?>">
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="card p-4">
        <h2 class="mb-3 font-semibold"><?= esc(t('tools.preview')) ?></h2>
        <div id="docs-preview" class="min-h-[280px] border p-3 text-sm" style="background:#fff;color:#1B1713;">
            <?= esc(t('tools.preview_empty')) ?>
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
            <button type="submit" class="btn-primary" <?= (!empty($is_locked) || !empty($is_exhausted)) ? 'disabled' : '' ?>>
                <?= icon('lucide', 'file-down', 20) ?> <?= esc(t('tools.export_pdf')) ?>
            </button>
            <button type="button" id="docs-print" class="btn-secondary"><?= icon('lucide', 'printer', 20) ?> <?= esc(t('tools.print')) ?></button>
        </div>
    </section>
</div>
<?php else: ?>
    <p class="card p-4 text-sm"><?= esc(t('tools.docs_no_type')) ?></p>
<?php endif; ?>
</form>

<?php if (!empty($saved)): ?>
<section class="card mt-4 p-4">
    <h2 class="mb-2 font-semibold"><?= esc(t('tools.saved_outputs')) ?></h2>
    <ul class="list-disc pl-5 text-sm">
        <?php foreach ($saved as $row): ?>
            <li><?= esc($row['title'] ?? t('tools.docs_title')) ?> — <?= esc(format_date($row['created_at'] ?? null)) ?></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<?php if ($selected !== null): ?>
<script type="application/json" id="docs-template-json"><?= json_encode(['html' => $selected['layout_html']], JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= esc(asset('js/tools/docs.js')) ?>"></script>
<?php endif; ?>
