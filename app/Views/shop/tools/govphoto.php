<?php
/**
 * Meme Studio — Gov photo & signature (M4, FR-TOOL-10/11/12).
 * Crop in the browser (Cropper.js, square for photo, wide for signature),
 * signature background cleaned to white on canvas, KB target met by
 * quality search before download. Bulk: same rules for every file, one ZIP.
 * $photo_w/$photo_h/$sig_w/$sig_h/$kb_target/$max_image_mb/$max_bulk/$saved
 * come from GovPhotoController::show(); the header partial needs
 * $tool_key/$tool/$customers/$selected_customer_id/$remaining/$trial_total/
 * $is_paid/$is_locked/$is_exhausted (see ToolOutputService::pageData()).
 */
?>
<h1 class="mb-1 text-2xl font-bold"><?= esc($title) ?></h1>
<p class="mb-4 text-sm opacity-80"><?= esc(t('tools.govphoto_hint')) ?></p>

<?php require BASE_PATH . '/app/Views/shop/tools/_tool_header.php'; ?>

<div id="govphoto-app"
     data-csrf="<?= esc(csrf_token()) ?>"
     data-photo-w="<?= (int) $photo_w ?>" data-photo-h="<?= (int) $photo_h ?>"
     data-sig-w="<?= (int) $sig_w ?>" data-sig-h="<?= (int) $sig_h ?>"
     data-kb-target="<?= (int) $kb_target ?>"
     data-max-image-mb="<?= (int) $max_image_mb ?>" data-max-bulk="<?= (int) $max_bulk ?>"
     data-save-url="<?= esc(url('shop/tools/govphoto/save')) ?>"
     data-save-bulk-url="<?= esc(url('shop/tools/govphoto/save-bulk')) ?>"
     data-process-url="<?= esc(url('shop/tools/govphoto/process')) ?>">

    <section class="card mb-4 p-4" aria-labelledby="govphoto-kind-heading">
        <h2 id="govphoto-kind-heading" class="mb-3 text-lg font-semibold"><?= esc(t('tools.govphoto_kind')) ?></h2>
        <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="<?= esc(t('tools.govphoto_kind')) ?>">
            <button type="button" class="btn-secondary govphoto-kind govphoto-kind-active" data-kind="photo" role="radio" aria-checked="true"><?= icon('lucide', 'user', 20) ?> <?= esc(t('tools.govphoto_photo')) ?> (<?= (int) $photo_w ?>×<?= (int) $photo_h ?>)</button>
            <button type="button" class="btn-secondary govphoto-kind" data-kind="signature" role="radio" aria-checked="false"><?= icon('lucide', 'pen-line', 20) ?> <?= esc(t('tools.govphoto_signature')) ?> (<?= (int) $sig_w ?>×<?= (int) $sig_h ?>)</button>
        </div>
        <div class="mt-4 grid gap-3 md:grid-cols-2">
            <div>
                <label class="form-label" for="govphoto-file"><?= esc(t('tools.govphoto_upload')) ?></label>
                <input id="govphoto-file" type="file" accept="image/*" capture="environment" class="form-input">
                <p class="mt-1 text-xs opacity-70"><?= esc(t('tools.govphoto_upload_hint')) ?></p>
            </div>
            <div>
                <label class="form-label" for="govphoto-kb"><?= esc(t('tools.govphoto_kb_target')) ?></label>
                <div class="flex gap-2">
                    <select id="govphoto-kb" class="form-input">
                        <option value="50">50 KB</option>
                        <option value="100"<?= (int) $kb_target === 100 ? ' selected' : '' ?>>100 KB</option>
                        <option value="200">200 KB</option>
                        <option value="custom"><?= esc(t('tools.govphoto_kb_custom')) ?></option>
                    </select>
                    <input id="govphoto-kb-custom" type="number" min="10" max="2000" value="<?= (int) $kb_target ?>" class="form-input" style="display:none" aria-label="<?= esc(t('tools.govphoto_kb_custom')) ?>">
                </div>
                <label class="mt-2 flex items-center gap-2 text-sm">
                    <input id="govphoto-shrink" type="checkbox"> <?= esc(t('tools.govphoto_allow_shrink')) ?>
                </label>
            </div>
        </div>
    </section>

    <section class="card mb-4 p-4" aria-labelledby="govphoto-crop-heading">
        <h2 id="govphoto-crop-heading" class="mb-2 text-lg font-semibold"><?= esc(t('tools.govphoto_crop')) ?></h2>
        <p class="mb-3 text-sm opacity-80"><?= esc(t('tools.govphoto_crop_hint')) ?></p>
        <div class="govphoto-crop-wrap" style="max-height:420px;overflow:hidden;background:#00000010">
            <img id="govphoto-img" alt="" style="max-width:100%;display:none">
        </div>
        <p id="govphoto-nophoto" class="text-sm opacity-70"><?= esc(t('tools.preview_empty')) ?></p>
        <div id="govphoto-result" class="mt-3 hidden" aria-live="polite">
            <canvas id="govphoto-canvas" class="border" style="max-width:100%"></canvas>
            <p id="govphoto-meta" class="mt-2 text-sm font-semibold"></p>
            <p id="govphoto-warn" class="flash flash-warning mt-2 hidden" role="alert"></p>
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" id="govphoto-apply" class="btn-primary" disabled><?= icon('lucide', 'crop', 20) ?> <?= esc(t('tools.govphoto_apply')) ?></button>
            <button type="button" id="govphoto-download" class="btn-primary" disabled><?= icon('lucide', 'download', 20) ?> <?= esc(t('tools.govphoto_download')) ?></button>
            <button type="button" id="govphoto-server" class="btn-secondary" disabled><?= esc(t('tools.govphoto_server_process')) ?></button>
        </div>
        <p class="mt-2 text-xs opacity-70"><?= esc(t('tools.govphoto_server_hint')) ?></p>
    </section>

    <section class="card mb-4 p-4" aria-labelledby="govphoto-bulk-heading">
        <h2 id="govphoto-bulk-heading" class="mb-2 text-lg font-semibold"><?= esc(t('tools.govphoto_bulk')) ?></h2>
        <p class="mb-3 text-sm opacity-80"><?= esc(t('tools.govphoto_bulk_hint')) ?></p>
        <label class="form-label" for="govphoto-bulk-files"><?= esc(t('tools.govphoto_bulk_files')) ?></label>
        <input id="govphoto-bulk-files" type="file" accept="image/*" multiple class="form-input">
        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" id="govphoto-bulk-run" class="btn-primary" disabled><?= icon('lucide', 'layers', 20) ?> <?= esc(t('tools.govphoto_bulk_run')) ?></button>
            <button type="button" id="govphoto-bulk-zip" class="btn-primary" disabled><?= icon('lucide', 'archive', 20) ?> <?= esc(t('tools.govphoto_bulk_zip')) ?></button>
        </div>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full text-sm" id="govphoto-bulk-table" hidden>
                <thead><tr>
                    <th class="text-left"><?= esc(t('tools.bulk_file')) ?></th>
                    <th class="text-left"><?= esc(t('tools.bulk_pixels')) ?></th>
                    <th class="text-left"><?= esc(t('tools.bulk_kb')) ?></th>
                    <th class="text-left"><?= esc(t('tools.bulk_status')) ?></th>
                </tr></thead>
                <tbody id="govphoto-bulk-rows"></tbody>
            </table>
        </div>
        <p id="govphoto-bulk-status" class="mt-2 text-sm" aria-live="polite"></p>
    </section>

    <?php if (!empty($saved)): ?>
    <section class="card mb-4 p-4">
        <h2 class="mb-2 text-lg font-semibold"><?= esc(t('tools.saved_outputs')) ?></h2>
        <ul class="text-sm">
            <?php foreach ($saved as $row): ?>
            <li><?= esc($row['title'] ?? $row['original_name'] ?? '') ?> · <?= esc($row['customer_name'] ?? '') ?> · <?= esc(format_date($row['created_at'])) ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>
</div>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css">
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js"></script>
<script src="<?= esc(asset('js/tools/govphoto.js')) ?>"></script>
