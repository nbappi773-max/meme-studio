<?php
/**
 * Meme Studio — Image to PDF (M4, FR-TOOL-20). One or more images -> one
 * A4 PDF, one image per page fitted with margins in the shop's order, or
 * a 2x2 grid. Several sets -> one PDF per set -> ZIP (bulk via the server
 * build endpoint, one set at a time).
 */
?>
<h1 class="mb-1 text-2xl font-bold"><?= esc($title) ?></h1>
<p class="mb-4 text-sm opacity-80"><?= esc(t('tools.img_to_pdf_hint')) ?></p>

<?php require BASE_PATH . '/app/Views/shop/tools/_tool_header.php'; ?>

<div id="img-to-pdf-app"
     data-csrf="<?= esc(csrf_token()) ?>"
     data-tool="img_to_pdf"
     data-max-image-mb="<?= (int) $max_image_mb ?>" data-max-bulk="<?= (int) $max_bulk ?>"
     data-build-url="<?= esc(url('shop/tools/img-to-pdf/build')) ?>"
     data-tcpdf="<?= !empty($tcpdf_available) ? '1' : '0' ?>">

    <?php if (empty($tcpdf_available)): ?>
    <div class="flash flash-warning" role="alert"><?= esc(t('tools.img_pdf_unavailable')) ?></div>
    <?php endif; ?>

    <section class="card mb-4 p-4">
        <label class="form-label" for="img-to-pdf-files"><?= esc(t('tools.img_to_pdf_files')) ?></label>
        <input id="img-to-pdf-files" type="file" accept="image/*" multiple class="form-input">
        <p class="mt-1 text-xs opacity-70"><?= esc(t('tools.img_to_pdf_order_hint')) ?></p>

        <ol id="img-to-pdf-list" class="mt-3 flex flex-col gap-2 text-sm"></ol>

        <div class="mt-4">
            <span class="form-label"><?= esc(t('tools.img_to_pdf_layout')) ?></span>
            <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="<?= esc(t('tools.img_to_pdf_layout')) ?>">
                <button type="button" class="btn-secondary img-pdf-layout img-pdf-layout-active" data-layout="single" role="radio" aria-checked="true"><?= esc(t('tools.img_to_pdf_single')) ?></button>
                <button type="button" class="btn-secondary img-pdf-layout" data-layout="grid" role="radio" aria-checked="false"><?= esc(t('tools.img_to_pdf_grid')) ?></button>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" id="img-to-pdf-build" class="btn-primary" disabled><?= icon('lucide', 'file-text', 20) ?> <?= esc(t('tools.img_to_pdf_build')) ?></button>
        </div>
        <p id="img-to-pdf-status" class="mt-2 text-sm" aria-live="polite"></p>
    </section>
</div>

<script src="<?= esc(asset('js/tools/image_suite.js')) ?>"></script>
