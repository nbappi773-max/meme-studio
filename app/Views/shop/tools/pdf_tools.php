<?php
/**
 * Meme Studio — PDF tools (M4, FR-TOOL-15/16). One page, seven tabs:
 * merge, split, reorder, compress, PDF to image, PDF to text, page numbers.
 * Each tool shows input page count + size BEFORE processing (inspect
 * endpoint) and output size after. Admin maxima are shown up front.
 * $tools/$remaining_by_tool/$locked_by_tool/$fpdi_ready/$tcpdf_available/
 * $ghostscript/$poppler/$max_pdf_mb/$max_pdf_pages/$max_bulk come from
 * PdfToolsController::show(). The customer picker in the header partial
 * applies to all seven tabs.
 */
$tabNames = [
    'pdf_merge' => t('tools.pdf_merge'),
    'pdf_split' => t('tools.pdf_split'),
    'pdf_reorder' => t('tools.pdf_reorder'),
    'pdf_compress' => t('tools.pdf_compress'),
    'pdf_to_image' => t('tools.pdf_to_image'),
    'pdf_to_text' => t('tools.pdf_to_text'),
    'pdf_pagenum' => t('tools.pdf_pagenum'),
];
?>
<h1 class="mb-1 text-2xl font-bold"><?= esc($title) ?></h1>
<p class="mb-4 text-sm opacity-80"><?= esc(t('tools.pdf_hint')) ?></p>

<?php require BASE_PATH . '/app/Views/shop/tools/_tool_header.php'; ?>

<div id="pdf-tools-app"
     data-csrf="<?= esc(csrf_token()) ?>"
     data-inspect-url="<?= esc(url('shop/tools/pdf/inspect')) ?>"
     data-merge-url="<?= esc(url('shop/tools/pdf/merge')) ?>"
     data-split-url="<?= esc(url('shop/tools/pdf/split')) ?>"
     data-reorder-url="<?= esc(url('shop/tools/pdf/reorder')) ?>"
     data-compress-url="<?= esc(url('shop/tools/pdf/compress')) ?>"
     data-to-image-url="<?= esc(url('shop/tools/pdf/to-image')) ?>"
     data-to-text-url="<?= esc(url('shop/tools/pdf/to-text')) ?>"
     data-pagenum-url="<?= esc(url('shop/tools/pdf/pagenum')) ?>"
     data-max-pdf-mb="<?= (int) $max_pdf_mb ?>"
     data-max-pdf-pages="<?= (int) $max_pdf_pages ?>"
     data-ocr-url="<?= esc(url('shop/tools/ocr')) ?>">

    <div class="card mb-4 p-4 text-sm" role="status">
        <p>
            <?php if (!empty($fpdi_ready)): ?>
                <?= icon('lucide', 'check-circle-2', 20) ?> <?= esc(t('tools.pdf_fpdi_ready')) ?>
            <?php else: ?>
                <?= icon('lucide', 'alert-triangle', 20) ?> <?= esc(t('tools.pdf_fpdi_missing')) ?>
            <?php endif; ?>
        </p>
        <p class="mt-1">
            <?= esc(t('tools.pdf_limits', ['mb' => (int) $max_pdf_mb, 'pages' => (int) $max_pdf_pages])) ?>
        </p>
        <p class="mt-1">
            <?= esc(t('tools.pdf_compress_method', ['method' => !empty($ghostscript) ? t('tools.pdf_gs') : t('tools.pdf_resave')])) ?>
            <?php if (empty($ghostscript)): ?><?= esc(t('tools.pdf_resave_note')) ?><?php endif; ?>
            <?php if (empty($ghostscript) && empty($poppler)): ?> <?= esc(t('tools.pdf_to_image_browser')) ?><?php endif; ?>
        </p>
    </div>

    <div class="mb-4 flex flex-wrap gap-2" role="tablist" aria-label="<?= esc($title) ?>">
        <?php $first = true; foreach ($tabNames as $key => $label): ?>
        <button type="button" class="btn-secondary pdf-tab<?= $first ? ' pdf-tab-active' : '' ?>" data-tab="<?= esc($key) ?>" role="tab" aria-selected="<?= $first ? 'true' : 'false' ?>">
            <?= esc($label) ?>
            <?php if (!empty($locked_by_tool[$key])): ?> (<?= esc(t('tools.locked')) ?>)<?php endif; ?>
        </button>
        <?php $first = false; endforeach; ?>
    </div>

    <?php foreach ($tabNames as $key => $label): ?>
    <section class="card pdf-panel mb-4 p-4<?= $key === 'pdf_merge' ? '' : ' hidden' ?>" data-panel="<?= esc($key) ?>" aria-label="<?= esc($label) ?>">
        <h2 class="mb-1 text-lg font-semibold"><?= esc($label) ?></h2>
        <p class="mb-3 text-sm opacity-80"><?= esc(t('tools.' . $key . '_hint')) ?></p>
        <p class="mb-3 text-sm">
            <?php if (!empty($is_paid)): ?>
                <span class="font-semibold"><?= esc(t('tools.uses_unlimited')) ?></span>
            <?php else: ?>
                <span class="font-semibold"><?= esc(t('trial.uses_remaining', ['remaining' => (int) $remaining_by_tool[$key], 'total' => (int) $trial_total])) ?></span>
            <?php endif; ?>
        </p>

        <?php if ($key === 'pdf_merge'): ?>
            <label class="form-label" for="pdf-merge-files"><?= esc(t('tools.pdf_merge_files')) ?></label>
            <input id="pdf-merge-files" type="file" accept="application/pdf" multiple class="form-input">
            <ol id="pdf-merge-list" class="mt-3 flex flex-col gap-2 text-sm"></ol>
            <div class="mt-3"><button type="button" id="pdf-merge-run" class="btn-primary" disabled><?= icon('lucide', 'combine', 20) ?> <?= esc(t('tools.pdf_merge_run')) ?></button></div>

        <?php elseif ($key === 'pdf_split'): ?>
            <label class="form-label" for="pdf-split-file"><?= esc(t('tools.pdf_one_file')) ?></label>
            <input id="pdf-split-file" type="file" accept="application/pdf" class="form-input">
            <div class="mt-3 flex flex-wrap gap-2" role="radiogroup" aria-label="<?= esc(t('tools.pdf_split_mode')) ?>">
                <button type="button" class="btn-secondary pdf-split-mode pdf-split-mode-active" data-mode="pages" role="radio" aria-checked="true"><?= esc(t('tools.pdf_split_pages')) ?></button>
                <button type="button" class="btn-secondary pdf-split-mode" data-mode="range" role="radio" aria-checked="false"><?= esc(t('tools.pdf_split_range')) ?></button>
            </div>
            <div id="pdf-split-ranges" class="mt-3 hidden">
                <label class="form-label" for="pdf-split-range-text"><?= esc(t('tools.pdf_split_range_label')) ?></label>
                <input id="pdf-split-range-text" type="text" placeholder="1-3, 5-7" class="form-input">
                <p class="mt-1 text-xs opacity-70"><?= esc(t('tools.pdf_split_range_hint')) ?></p>
            </div>
            <div class="mt-3"><button type="button" id="pdf-split-run" class="btn-primary" disabled><?= icon('lucide', 'scissors', 20) ?> <?= esc(t('tools.pdf_split_run')) ?></button></div>

        <?php elseif ($key === 'pdf_reorder'): ?>
            <label class="form-label" for="pdf-reorder-file"><?= esc(t('tools.pdf_one_file')) ?></label>
            <input id="pdf-reorder-file" type="file" accept="application/pdf" class="form-input">
            <p class="mt-1 text-xs opacity-70"><?= esc(t('tools.pdf_reorder_hint2')) ?></p>
            <ol id="pdf-reorder-list" class="mt-3 flex flex-col gap-2 text-sm"></ol>
            <div class="mt-3"><button type="button" id="pdf-reorder-run" class="btn-primary" disabled><?= icon('lucide', 'arrow-up-down', 20) ?> <?= esc(t('tools.pdf_reorder_run')) ?></button></div>

        <?php elseif ($key === 'pdf_compress'): ?>
            <label class="form-label" for="pdf-compress-file"><?= esc(t('tools.pdf_one_file')) ?></label>
            <input id="pdf-compress-file" type="file" accept="application/pdf" class="form-input">
            <div class="mt-3">
                <label class="form-label" for="pdf-compress-quality"><?= esc(t('tools.pdf_compress_quality')) ?></label>
                <select id="pdf-compress-quality" class="form-input">
                    <option value="screen"><?= esc(t('tools.pdf_compress_screen')) ?></option>
                    <option value="ebook"><?= esc(t('tools.pdf_compress_ebook')) ?></option>
                    <option value="print"><?= esc(t('tools.pdf_compress_print')) ?></option>
                </select>
            </div>
            <div class="mt-3"><button type="button" id="pdf-compress-run" class="btn-primary" disabled><?= icon('lucide', 'minimize-2', 20) ?> <?= esc(t('tools.pdf_compress_run')) ?></button></div>

        <?php elseif ($key === 'pdf_to_image'): ?>
            <label class="form-label" for="pdf-to-image-file"><?= esc(t('tools.pdf_one_file')) ?></label>
            <input id="pdf-to-image-file" type="file" accept="application/pdf" class="form-input">
            <div class="mt-3 grid gap-3 md:grid-cols-2">
                <div>
                    <label class="form-label" for="pdf-to-image-format"><?= esc(t('tools.img_format')) ?></label>
                    <select id="pdf-to-image-format" class="form-input">
                        <option value="jpg">JPG</option>
                        <option value="png">PNG</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="pdf-to-image-dpi"><?= esc(t('tools.pdf_to_image_dpi')) ?></label>
                    <select id="pdf-to-image-dpi" class="form-input">
                        <option value="72">72 DPI</option>
                        <option value="150" selected>150 DPI</option>
                        <option value="300">300 DPI</option>
                    </select>
                </div>
            </div>
            <div class="mt-3"><button type="button" id="pdf-to-image-run" class="btn-primary" disabled><?= icon('lucide', 'image', 20) ?> <?= esc(t('tools.pdf_to_image_run')) ?></button></div>

        <?php elseif ($key === 'pdf_to_text'): ?>
            <label class="form-label" for="pdf-to-text-file"><?= esc(t('tools.pdf_one_file')) ?></label>
            <input id="pdf-to-text-file" type="file" accept="application/pdf" class="form-input">
            <div class="mt-3"><button type="button" id="pdf-to-text-run" class="btn-primary" disabled><?= icon('lucide', 'file-text', 20) ?> <?= esc(t('tools.pdf_to_text_run')) ?></button></div>
            <label class="form-label mt-4" for="pdf-to-text-out"><?= esc(t('tools.pdf_to_text_out')) ?></label>
            <textarea id="pdf-to-text-out" rows="8" readonly class="form-input" placeholder="<?= esc(t('tools.pdf_to_text_placeholder')) ?>"></textarea>
            <div class="mt-2 flex flex-wrap gap-2">
                <button type="button" id="pdf-to-text-copy" class="btn-secondary"><?= esc(t('tools.bijoy_copy')) ?></button>
                <button type="button" id="pdf-to-text-download" class="btn-secondary" disabled><?= esc(t('tools.pdf_to_text_download')) ?></button>
            </div>

        <?php elseif ($key === 'pdf_pagenum'): ?>
            <label class="form-label" for="pdf-pagenum-file"><?= esc(t('tools.pdf_one_file')) ?></label>
            <input id="pdf-pagenum-file" type="file" accept="application/pdf" class="form-input">
            <div class="mt-3 grid gap-3 md:grid-cols-2">
                <div>
                    <label class="form-label" for="pdf-pagenum-position"><?= esc(t('tools.pdf_pagenum_position')) ?></label>
                    <select id="pdf-pagenum-position" class="form-input">
                        <option value="bc"><?= esc(t('tools.pdf_pagenum_bc')) ?></option>
                        <option value="bl"><?= esc(t('tools.pdf_pagenum_bl')) ?></option>
                        <option value="br"><?= esc(t('tools.pdf_pagenum_br')) ?></option>
                        <option value="tc"><?= esc(t('tools.pdf_pagenum_tc')) ?></option>
                        <option value="tl"><?= esc(t('tools.pdf_pagenum_tl')) ?></option>
                        <option value="tr"><?= esc(t('tools.pdf_pagenum_tr')) ?></option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="pdf-pagenum-format"><?= esc(t('tools.pdf_pagenum_format')) ?></label>
                    <select id="pdf-pagenum-format" class="form-input">
                        <option value="n">1, 2, 3…</option>
                        <option value="page-n">Page 1</option>
                        <option value="n-of-total">1 / 12</option>
                    </select>
                </div>
            </div>
            <div class="mt-3"><button type="button" id="pdf-pagenum-run" class="btn-primary" disabled><?= icon('lucide', 'hash', 20) ?> <?= esc(t('tools.pdf_pagenum_run')) ?></button></div>
        <?php endif; ?>

        <p class="pdf-inspect mt-3 text-sm" aria-live="polite"></p>
        <p class="pdf-status mt-1 text-sm font-semibold" aria-live="polite"></p>
        <div class="pdf-progress mt-2 hidden" role="progressbar" aria-label="<?= esc(t('common.loading')) ?>">
            <div class="pdf-progress-bar" style="height:8px;background:var(--ember);width:0%"></div>
        </div>
    </section>
    <?php endforeach; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/pdfjs-dist@4.2.67/build/pdf.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js"></script>
<script src="<?= esc(asset('js/tools/pdf_tools.js')) ?>"></script>
