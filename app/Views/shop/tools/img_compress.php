<?php
/**
 * Meme Studio — Image KB compression (M4, FR-TOOL-18). Targets 50 / 100 /
 * 200 KB or custom; quality first, dimensions only when the shop allows it.
 * Before/after KB + dimensions shown; bulk -> ZIP with per-file pass/fail.
 */
?>
<h1 class="mb-1 text-2xl font-bold"><?= esc($title) ?></h1>
<p class="mb-4 text-sm opacity-80"><?= esc(t('tools.img_compress_hint')) ?></p>

<?php require BASE_PATH . '/app/Views/shop/tools/_tool_header.php'; ?>

<div id="img-compress-app"
     data-csrf="<?= esc(csrf_token()) ?>"
     data-tool="img_compress"
     data-max-image-mb="<?= (int) $max_image_mb ?>" data-max-bulk="<?= (int) $max_bulk ?>"
     data-save-url="<?= esc(url('shop/tools/img/save')) ?>"
     data-save-bulk-url="<?= esc(url('shop/tools/img/save-bulk')) ?>"
     data-process-url="<?= esc(url('shop/tools/img-compress/process')) ?>">

    <section class="card mb-4 p-4">
        <label class="form-label" for="img-compress-file"><?= esc(t('tools.img_choose')) ?></label>
        <input id="img-compress-file" type="file" accept="image/*" class="form-input">
        <p id="img-compress-orig" class="mt-1 text-sm opacity-70"></p>

        <div class="mt-4">
            <span class="form-label"><?= esc(t('tools.img_compress_target')) ?></span>
            <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="<?= esc(t('tools.img_compress_target')) ?>">
                <button type="button" class="btn-secondary img-target img-target-active" data-kb="50" role="radio" aria-checked="true">50 KB</button>
                <button type="button" class="btn-secondary img-target" data-kb="100" role="radio" aria-checked="false">100 KB</button>
                <button type="button" class="btn-secondary img-target" data-kb="200" role="radio" aria-checked="false">200 KB</button>
                <button type="button" class="btn-secondary img-target" data-kb="custom" role="radio" aria-checked="false"><?= esc(t('tools.govphoto_kb_custom')) ?></button>
            </div>
            <input id="img-compress-kb-custom" type="number" min="5" max="5000" value="100" class="form-input mt-2" style="max-width:160px;display:none" aria-label="<?= esc(t('tools.govphoto_kb_custom')) ?>">
        </div>

        <div class="mt-3 grid gap-3 md:grid-cols-2">
            <div>
                <label class="form-label" for="img-compress-format"><?= esc(t('tools.img_format')) ?></label>
                <select id="img-compress-format" class="form-input">
                    <option value="jpg">JPG</option>
                    <option value="webp"<?= empty($webp_available) ? ' disabled' : '' ?>>WebP</option>
                    <option value="png">PNG</option>
                </select>
            </div>
            <div class="flex items-end">
                <label class="flex items-center gap-2 text-sm">
                    <input id="img-compress-shrink" type="checkbox"> <?= esc(t('tools.img_compress_allow_shrink')) ?>
                </label>
            </div>
        </div>

        <div id="img-compress-result" class="mt-4 hidden">
            <canvas id="img-compress-canvas" class="border" style="max-width:100%"></canvas>
            <p id="img-compress-meta" class="mt-2 text-sm font-semibold" aria-live="polite"></p>
            <p id="img-compress-warn" class="flash flash-warning mt-2 hidden" role="alert"></p>
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" id="img-compress-run" class="btn-primary" disabled><?= icon('lucide', 'minimize-2', 20) ?> <?= esc(t('tools.img_compress_run')) ?></button>
            <button type="button" id="img-compress-download" class="btn-primary" disabled><?= icon('lucide', 'download', 20) ?> <?= esc(t('tools.img_download')) ?></button>
            <button type="button" id="img-compress-server" class="btn-secondary" disabled><?= esc(t('tools.img_server_process')) ?></button>
        </div>
    </section>

    <section class="card mb-4 p-4">
        <h2 class="mb-2 text-lg font-semibold"><?= esc(t('tools.img_bulk')) ?></h2>
        <label class="form-label" for="img-compress-bulk-files"><?= esc(t('tools.img_bulk_files')) ?></label>
        <input id="img-compress-bulk-files" type="file" accept="image/*" multiple class="form-input">
        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" id="img-compress-bulk-run" class="btn-primary" disabled><?= esc(t('tools.img_bulk_run')) ?></button>
            <button type="button" id="img-compress-bulk-zip" class="btn-primary" disabled><?= esc(t('tools.img_bulk_zip')) ?></button>
        </div>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full text-sm" id="img-compress-bulk-table" hidden>
                <thead><tr>
                    <th class="text-left"><?= esc(t('tools.bulk_file')) ?></th>
                    <th class="text-left"><?= esc(t('tools.bulk_before')) ?></th>
                    <th class="text-left"><?= esc(t('tools.bulk_after')) ?></th>
                    <th class="text-left"><?= esc(t('tools.bulk_status')) ?></th>
                </tr></thead>
                <tbody id="img-compress-bulk-rows"></tbody>
            </table>
        </div>
        <p id="img-compress-bulk-status" class="mt-2 text-sm" aria-live="polite"></p>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js"></script>
<script src="<?= esc(asset('js/tools/image_suite.js')) ?>"></script>
