<?php
/**
 * Meme Studio — ID card layout (M3, FR-TOOL-04). Front + back upload,
 * auto-crop each side to the card (85.6 × 54 mm), both sides at actual size
 * on one A4 page, colour / B&W choice, front-only option, PDF export.
 */
?>
<?= View::partial('shop/tools/_tool_header', get_defined_vars()) ?>

<div class="card mb-4 p-4" data-cdn-warning hidden>
    <p class="text-sm font-semibold"><?= esc(t('tools.cdn_failed')) ?></p>
    <p class="text-sm opacity-70"><?= esc(t('tools.cdn_failed_hint')) ?></p>
</div>

<div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
    <section class="card p-4">
        <h2 class="mb-3 font-semibold"><?= esc(t('tools.idcard_upload')) ?></h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="btn-secondary mb-2 inline-flex cursor-pointer">
                    <?= icon('lucide', 'upload', 20) ?> <?= esc(t('tools.idcard_front')) ?>
                    <input type="file" id="idcard-front-file" accept="image/*" capture="environment" class="hidden">
                </label>
                <div id="idcard-front-wrap" class="hidden"><img id="idcard-front-img" alt="" class="max-h-[260px] w-full object-contain"></div>
            </div>
            <div>
                <label class="btn-secondary mb-2 inline-flex cursor-pointer">
                    <?= icon('lucide', 'upload', 20) ?> <?= esc(t('tools.idcard_back')) ?>
                    <input type="file" id="idcard-back-file" accept="image/*" capture="environment" class="hidden">
                </label>
                <div id="idcard-back-wrap" class="hidden"><img id="idcard-back-img" alt="" class="max-h-[260px] w-full object-contain"></div>
            </div>
        </div>
        <div class="mt-4 grid grid-cols-2 gap-3">
            <div>
                <label class="text-sm font-semibold" for="idcard-layout"><?= esc(t('tools.idcard_layout')) ?></label>
                <select id="idcard-layout" class="form-input">
                    <option value="both"><?= esc(t('tools.idcard_both')) ?></option>
                    <option value="front"><?= esc(t('tools.idcard_front_only')) ?></option>
                </select>
            </div>
            <div>
                <label class="text-sm font-semibold" for="idcard-colour"><?= esc(t('tools.idcard_colour')) ?></label>
                <select id="idcard-colour" class="form-input">
                    <option value="colour"><?= esc(t('tools.idcard_colour_option')) ?></option>
                    <option value="bw"><?= esc(t('tools.idcard_bw_option')) ?></option>
                </select>
            </div>
        </div>
        <p class="mt-3 text-xs opacity-70"><?= esc(t('tools.idcard_size_note', ['w' => $card_w_mm, 'h' => $card_h_mm])) ?></p>
    </section>

    <section class="card p-4">
        <h2 class="mb-3 font-semibold"><?= esc(t('tools.preview')) ?></h2>
        <div id="idcard-preview" class="mx-auto flex min-h-[280px] items-center justify-center border border-dashed p-2 text-sm opacity-70" style="background:#fff;color:#1B1713;max-width:420px;">
            <?= esc(t('tools.preview_empty')) ?>
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
            <button type="button" id="idcard-export" class="btn-primary" data-save-url="<?= esc(url('shop/tools/idcard/save')) ?>" <?= (!empty($is_locked) || !empty($is_exhausted)) ? 'disabled' : '' ?>>
                <?= icon('lucide', 'file-down', 20) ?> <?= esc(t('tools.export_pdf')) ?>
            </button>
            <button type="button" id="idcard-print" class="btn-secondary"><?= icon('lucide', 'printer', 20) ?> <?= esc(t('tools.print')) ?></button>
        </div>
        <p id="idcard-status" class="mt-3 text-sm" role="status"></p>
    </section>
</div>

<?php if (!empty($saved)): ?>
<section class="card mt-4 p-4">
    <h2 class="mb-2 font-semibold"><?= esc(t('tools.saved_outputs')) ?></h2>
    <ul class="list-disc pl-5 text-sm">
        <?php foreach ($saved as $row): ?>
            <li><?= esc($row['title'] ?? t('tools.idcard_title')) ?> — <?= esc(format_date($row['created_at'] ?? null)) ?></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="<?= esc(asset('js/tools/cropper-init.js')) ?>"></script>
<script src="<?= esc(asset('js/tools/idcard.js')) ?>"></script>
