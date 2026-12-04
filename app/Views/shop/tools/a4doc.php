<?php
/**
 * Meme Studio — A4 document clean-up (M3, FR-TOOL-05). Phone photo of a
 * document, corner-drag perspective correction + straighten, clean B&W /
 * colour enhance, fitted on A4, print-ready PDF. Multi-page input combines
 * into one PDF in the order shown. Correction/preview never count; the
 * export button saves + counts exactly once (a4doc.js).
 */
?>
<?= View::partial('shop/tools/_tool_header', get_defined_vars()) ?>

<div class="card mb-4 p-4" data-cdn-warning hidden>
    <p class="text-sm font-semibold"><?= esc(t('tools.cdn_failed')) ?></p>
    <p class="text-sm opacity-70"><?= esc(t('tools.cdn_failed_hint')) ?></p>
</div>

<div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
    <section class="card p-4">
        <h2 class="mb-3 font-semibold"><?= esc(t('tools.a4doc_upload')) ?></h2>
        <label class="btn-secondary mb-3 inline-flex cursor-pointer">
            <?= icon('lucide', 'upload', 20) ?> <?= esc(t('tools.a4doc_add_page')) ?>
            <input type="file" id="a4doc-file" accept="image/*" capture="environment" multiple class="hidden">
        </label>
        <p class="mb-3 text-xs opacity-70"><?= esc(t('tools.a4doc_corners_hint')) ?></p>
        <div id="a4doc-editor" class="relative hidden">
            <canvas id="a4doc-canvas" class="max-h-[420px] w-full border"></canvas>
        </div>
        <div class="mt-3 grid grid-cols-2 gap-3">
            <div>
                <label class="text-sm font-semibold" for="a4doc-mode"><?= esc(t('tools.a4doc_mode')) ?></label>
                <select id="a4doc-mode" class="form-input">
                    <option value="bw"><?= esc(t('tools.a4doc_bw')) ?></option>
                    <option value="colour"><?= esc(t('tools.a4doc_colour')) ?></option>
                </select>
            </div>
            <div>
                <label class="text-sm font-semibold" for="a4doc-contrast"><?= esc(t('tools.contrast')) ?> (<span id="a4doc-contrast-val">100</span>%)</label>
                <input type="range" id="a4doc-contrast" min="50" max="180" value="100" class="w-full">
            </div>
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" id="a4doc-apply" class="btn-secondary"><?= esc(t('tools.a4doc_apply')) ?></button>
            <button type="button" id="a4doc-auto" class="btn-secondary"><?= esc(t('tools.a4doc_auto_corners')) ?></button>
        </div>
        <h3 class="mb-2 mt-4 font-semibold"><?= esc(t('tools.a4doc_pages')) ?></h3>
        <ol id="a4doc-page-list" class="list-decimal pl-5 text-sm"></ol>
    </section>

    <section class="card p-4">
        <h2 class="mb-3 font-semibold"><?= esc(t('tools.preview')) ?></h2>
        <div id="a4doc-preview" class="mx-auto flex min-h-[280px] items-center justify-center border border-dashed p-2 text-sm opacity-70" style="background:#fff;color:#1B1713;max-width:420px;">
            <?= esc(t('tools.preview_empty')) ?>
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
            <button type="button" id="a4doc-export" class="btn-primary" data-save-url="<?= esc(url('shop/tools/a4doc/save')) ?>" <?= (!empty($is_locked) || !empty($is_exhausted)) ? 'disabled' : '' ?>>
                <?= icon('lucide', 'file-down', 20) ?> <?= esc(t('tools.export_pdf')) ?>
            </button>
            <button type="button" id="a4doc-print" class="btn-secondary"><?= icon('lucide', 'printer', 20) ?> <?= esc(t('tools.print')) ?></button>
        </div>
        <p id="a4doc-status" class="mt-3 text-sm" role="status"></p>
    </section>
</div>

<?php if (!empty($saved)): ?>
<section class="card mt-4 p-4">
    <h2 class="mb-2 font-semibold"><?= esc(t('tools.saved_outputs')) ?></h2>
    <ul class="list-disc pl-5 text-sm">
        <?php foreach ($saved as $row): ?>
            <li><?= esc($row['title'] ?? t('tools.a4doc_title')) ?> — <?= esc(format_date($row['created_at'] ?? null)) ?></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="<?= esc(asset('js/tools/cropper-init.js')) ?>"></script>
<script src="<?= esc(asset('js/tools/a4doc.js')) ?>"></script>
