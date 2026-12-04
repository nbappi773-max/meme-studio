<?php
/**
 * Meme Studio — OCR (M3, FR-TOOL-21). Upload a photo of handwritten or
 * printed text, run free OCR in the browser (Tesseract.js, eng+ben), correct
 * the recognised text in the EDITABLE box below (mandatory — OCR output is
 * never final), then export the corrected text to Word (.docx, or .doc when
 * PhpWord is not installed — labelled honestly) and PDF. The corrected text
 * saves to the customer workspace. Honest limit shown on the page: free OCR
 * is fair on neat handwriting, weak on messy handwriting.
 */
?>
<form method="post" action="<?= esc(url('shop/tools/ocr/export')) ?>" id="ocr-form">
<?= csrf_field() ?>
<?= View::partial('shop/tools/_tool_header', get_defined_vars()) ?>

<div class="flash flash-info" role="note">
    <?= icon('lucide', 'info', 20) ?> <?= esc(t('tools.ocr_limit')) ?>
    <?php if (!$phpword_available): ?>
        <span class="block text-sm"><?= esc(t('tools.ocr_doc_fallback')) ?></span>
    <?php endif; ?>
</div>

<div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
    <section class="card p-4">
        <h2 class="mb-3 font-semibold"><?= esc(t('tools.ocr_upload')) ?></h2>
        <label class="btn-secondary mb-3 inline-flex cursor-pointer">
            <?= icon('lucide', 'upload', 20) ?> <?= esc(t('tools.ocr_choose')) ?>
            <input type="file" id="ocr-file" accept="image/*" capture="environment" class="hidden">
        </label>
        <div id="ocr-img-wrap" class="mb-3 hidden"><img id="ocr-img" alt="" class="max-h-[300px] w-full object-contain"></div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="ocr-run" class="btn-secondary" disabled><?= icon('lucide', 'scan-line', 20) ?> <?= esc(t('tools.ocr_run')) ?></button>
            <span id="ocr-progress" class="text-sm" role="status"></span>
        </div>
        <div class="mt-3 grid grid-cols-2 gap-3">
            <div>
                <label class="text-sm font-semibold" for="ocr-title"><?= esc(t('tools.ocr_doc_title')) ?></label>
                <input id="ocr-title" name="title" class="form-input" value="<?= esc(t('tools.ocr_title')) ?>">
            </div>
            <div>
                <label class="text-sm font-semibold" for="ocr-format"><?= esc(t('tools.ocr_format')) ?></label>
                <select id="ocr-format" name="format" class="form-input">
                    <option value="pdf"><?= esc(t('tools.ocr_format_pdf')) ?></option>
                    <option value="docx"><?= esc($phpword_available ? t('tools.ocr_format_docx') : t('tools.ocr_format_doc')) ?></option>
                </select>
            </div>
        </div>
    </section>

    <section class="card p-4">
        <h2 class="mb-3 font-semibold"><?= esc(t('tools.ocr_correct')) ?> *</h2>
        <textarea id="ocr-text" name="corrected_text" rows="12" class="form-input" required placeholder="<?= esc(t('tools.ocr_text_placeholder')) ?>"></textarea>
        <p class="mt-1 text-xs opacity-70"><?= esc(t('tools.ocr_correct_hint')) ?></p>
        <div class="mt-4 flex flex-wrap gap-2">
            <button type="submit" class="btn-primary" <?= (!empty($is_locked) || !empty($is_exhausted)) ? 'disabled' : '' ?>>
                <?= icon('lucide', 'file-down', 20) ?> <?= esc(t('tools.ocr_export')) ?>
            </button>
            <button type="button" id="ocr-print" class="btn-secondary"><?= icon('lucide', 'printer', 20) ?> <?= esc(t('tools.print')) ?></button>
        </div>
    </section>
</div>
</form>

<?php if (!empty($saved)): ?>
<section class="card mt-4 p-4">
    <h2 class="mb-2 font-semibold"><?= esc(t('tools.saved_outputs')) ?></h2>
    <ul class="list-disc pl-5 text-sm">
        <?php foreach ($saved as $row): ?>
            <li><?= esc($row['title'] ?? t('tools.ocr_title')) ?> — <?= esc(format_date($row['created_at'] ?? null)) ?></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>
<script src="<?= esc(asset('js/tools/ocr.js')) ?>"></script>
