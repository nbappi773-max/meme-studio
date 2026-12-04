<?php
/**
 * Meme Studio — Image format conversion (M4, FR-TOOL-19). JPG / PNG / WebP,
 * single + bulk ZIP. JPG flattens transparency onto white; JPG/WebP
 * quality is selectable.
 */
?>
<h1 class="mb-1 text-2xl font-bold"><?= esc($title) ?></h1>
<p class="mb-4 text-sm opacity-80"><?= esc(t('tools.img_convert_hint')) ?></p>

<?php require BASE_PATH . '/app/Views/shop/tools/_tool_header.php'; ?>

<div id="img-convert-app"
     data-csrf="<?= esc(csrf_token()) ?>"
     data-tool="img_convert"
     data-max-image-mb="<?= (int) $max_image_mb ?>" data-max-bulk="<?= (int) $max_bulk ?>"
     data-save-url="<?= esc(url('shop/tools/img/save')) ?>"
     data-save-bulk-url="<?= esc(url('shop/tools/img/save-bulk')) ?>"
     data-process-url="<?= esc(url('shop/tools/img-convert/process')) ?>">

    <section class="card mb-4 p-4">
        <label class="form-label" for="img-convert-file"><?= esc(t('tools.img_choose')) ?></label>
        <input id="img-convert-file" type="file" accept="image/*" class="form-input">
        <p id="img-convert-orig" class="mt-1 text-sm opacity-70"></p>

        <div class="mt-4 grid gap-3 md:grid-cols-2">
            <div>
                <label class="form-label" for="img-convert-format"><?= esc(t('tools.img_convert_to')) ?></label>
                <select id="img-convert-format" class="form-input">
                    <option value="jpg">JPG</option>
                    <option value="png">PNG</option>
                    <option value="webp"<?= empty($webp_available) ? ' disabled' : '' ?>>WebP</option>
                </select>
                <p class="mt-1 text-xs opacity-70"><?= esc(t('tools.img_convert_jpg_note')) ?></p>
            </div>
            <div>
                <label class="form-label" for="img-convert-quality"><?= esc(t('tools.img_quality')) ?> (<span id="img-convert-quality-val">88</span>)</label>
                <input id="img-convert-quality" type="range" min="10" max="100" value="88" class="w-full">
            </div>
        </div>

        <div id="img-convert-result" class="mt-4 hidden">
            <canvas id="img-convert-canvas" class="border" style="max-width:100%"></canvas>
            <p id="img-convert-meta" class="mt-2 text-sm font-semibold" aria-live="polite"></p>
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" id="img-convert-run" class="btn-primary" disabled><?= icon('lucide', 'repeat', 20) ?> <?= esc(t('tools.img_convert_run')) ?></button>
            <button type="button" id="img-convert-download" class="btn-primary" disabled><?= icon('lucide', 'download', 20) ?> <?= esc(t('tools.img_download')) ?></button>
            <button type="button" id="img-convert-server" class="btn-secondary" disabled><?= esc(t('tools.img_server_process')) ?></button>
        </div>
    </section>

    <section class="card mb-4 p-4">
        <h2 class="mb-2 text-lg font-semibold"><?= esc(t('tools.img_bulk')) ?></h2>
        <label class="form-label" for="img-convert-bulk-files"><?= esc(t('tools.img_bulk_files')) ?></label>
        <input id="img-convert-bulk-files" type="file" accept="image/*" multiple class="form-input">
        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" id="img-convert-bulk-run" class="btn-primary" disabled><?= esc(t('tools.img_bulk_run')) ?></button>
            <button type="button" id="img-convert-bulk-zip" class="btn-primary" disabled><?= esc(t('tools.img_bulk_zip')) ?></button>
        </div>
        <ul id="img-convert-bulk-rows" class="mt-3 text-sm"></ul>
        <p id="img-convert-bulk-status" class="mt-2 text-sm" aria-live="polite"></p>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js"></script>
<script src="<?= esc(asset('js/tools/image_suite.js')) ?>"></script>
