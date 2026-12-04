<?php
/**
 * Meme Studio — Image resize (M4, FR-TOOL-17). Exact pixels (aspect lock)
 * or percentage, live preview with new dimensions + file size, presets
 * incl. 300x300, the shop's own remembered sizes, bulk -> ZIP.
 * Processing is Canvas-first; the server GD endpoint is the fallback.
 */
?>
<h1 class="mb-1 text-2xl font-bold"><?= esc($title) ?></h1>
<p class="mb-4 text-sm opacity-80"><?= esc(t('tools.img_resize_hint')) ?></p>

<?php require BASE_PATH . '/app/Views/shop/tools/_tool_header.php'; ?>

<div id="img-resize-app"
     data-csrf="<?= esc(csrf_token()) ?>"
     data-tool="img_resize"
     data-max-image-mb="<?= (int) $max_image_mb ?>" data-max-bulk="<?= (int) $max_bulk ?>"
     data-save-url="<?= esc(url('shop/tools/img/save')) ?>"
     data-save-bulk-url="<?= esc(url('shop/tools/img/save-bulk')) ?>"
     data-process-url="<?= esc(url('shop/tools/img-resize/process')) ?>"
     data-remember-url="<?= esc(url('shop/tools/img/remember-size')) ?>">

    <section class="card mb-4 p-4">
        <label class="form-label" for="img-resize-file"><?= esc(t('tools.img_choose')) ?></label>
        <input id="img-resize-file" type="file" accept="image/*" class="form-input">
        <p id="img-resize-orig" class="mt-1 text-sm opacity-70"></p>

        <div class="mt-4 flex flex-wrap gap-2" role="tablist" aria-label="<?= esc(t('tools.img_resize_mode')) ?>">
            <button type="button" class="btn-secondary img-mode img-mode-active" data-mode="pixels" role="tab" aria-selected="true"><?= esc(t('tools.img_mode_pixels')) ?></button>
            <button type="button" class="btn-secondary img-mode" data-mode="percent" role="tab" aria-selected="false"><?= esc(t('tools.img_mode_percent')) ?></button>
        </div>

        <div id="img-resize-pixels" class="mt-3 grid gap-3 md:grid-cols-3">
            <div>
                <label class="form-label" for="img-resize-w"><?= esc(t('tools.img_width')) ?></label>
                <input id="img-resize-w" type="number" min="1" max="10000" value="300" class="form-input">
            </div>
            <div>
                <label class="form-label" for="img-resize-h"><?= esc(t('tools.img_height')) ?></label>
                <input id="img-resize-h" type="number" min="1" max="10000" value="300" class="form-input">
            </div>
            <div class="flex items-end">
                <label class="flex items-center gap-2 text-sm">
                    <input id="img-resize-lock" type="checkbox" checked> <?= esc(t('tools.img_aspect_lock')) ?>
                </label>
            </div>
        </div>
        <div id="img-resize-percent" class="mt-3 hidden">
            <label class="form-label" for="img-resize-pct"><?= esc(t('tools.img_percent')) ?></label>
            <input id="img-resize-pct" type="number" min="1" max="400" value="50" class="form-input" style="max-width:160px">
        </div>

        <div class="mt-3">
            <span class="form-label"><?= esc(t('tools.img_presets')) ?></span>
            <div class="flex flex-wrap gap-2">
                <?php foreach ($presets as $p): ?>
                <button type="button" class="btn-secondary img-preset" data-w="<?= (int) $p['w'] ?>" data-h="<?= (int) $p['h'] ?>"><?= esc($p['label']) ?></button>
                <?php endforeach; ?>
                <?php foreach ($recent_sizes as $s): ?>
                <button type="button" class="btn-secondary img-preset img-preset-recent" data-w="<?= (int) $s['width'] ?>" data-h="<?= (int) $s['height'] ?>"><?= (int) $s['width'] ?> × <?= (int) $s['height'] ?> · <?= (int) $s['uses'] ?>×</button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="mt-3 grid gap-3 md:grid-cols-2">
            <div>
                <label class="form-label" for="img-resize-format"><?= esc(t('tools.img_format')) ?></label>
                <select id="img-resize-format" class="form-input">
                    <option value="jpg">JPG</option>
                    <option value="png">PNG</option>
                    <option value="webp"<?= empty($webp_available) ? ' disabled' : '' ?>>WebP<?= empty($webp_available) ? ' (' . esc(t('tools.img_webp_unavailable')) . ')' : '' ?></option>
                </select>
            </div>
            <div>
                <label class="form-label" for="img-resize-quality"><?= esc(t('tools.img_quality')) ?> (<span id="img-resize-quality-val">88</span>)</label>
                <input id="img-resize-quality" type="range" min="10" max="100" value="88" class="w-full">
            </div>
        </div>

        <div id="img-resize-preview" class="mt-4 hidden">
            <canvas id="img-resize-canvas" class="border" style="max-width:100%"></canvas>
            <p id="img-resize-meta" class="mt-2 text-sm font-semibold" aria-live="polite"></p>
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" id="img-resize-download" class="btn-primary" disabled><?= icon('lucide', 'download', 20) ?> <?= esc(t('tools.img_download')) ?></button>
            <button type="button" id="img-resize-server" class="btn-secondary" disabled><?= esc(t('tools.img_server_process')) ?></button>
        </div>
    </section>

    <section class="card mb-4 p-4">
        <h2 class="mb-2 text-lg font-semibold"><?= esc(t('tools.img_bulk')) ?></h2>
        <label class="form-label" for="img-resize-bulk-files"><?= esc(t('tools.img_bulk_files')) ?></label>
        <input id="img-resize-bulk-files" type="file" accept="image/*" multiple class="form-input">
        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" id="img-resize-bulk-run" class="btn-primary" disabled><?= esc(t('tools.img_bulk_run')) ?></button>
            <button type="button" id="img-resize-bulk-zip" class="btn-primary" disabled><?= esc(t('tools.img_bulk_zip')) ?></button>
        </div>
        <ul id="img-resize-bulk-rows" class="mt-3 text-sm"></ul>
        <p id="img-resize-bulk-status" class="mt-2 text-sm" aria-live="polite"></p>
    </section>

    <?php if (!empty($saved)): ?>
    <section class="card mb-4 p-4">
        <h2 class="mb-2 text-lg font-semibold"><?= esc(t('tools.saved_outputs')) ?></h2>
        <ul class="text-sm">
            <?php foreach ($saved as $row): ?>
            <li><?= esc($row['title'] ?? $row['original_name'] ?? '') ?> · <?= esc(format_date($row['created_at'])) ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js"></script>
<script src="<?= esc(asset('js/tools/image_suite.js')) ?>"></script>
