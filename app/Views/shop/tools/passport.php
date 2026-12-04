<?php
/**
 * Meme Studio — passport photo sheet (M3, FR-TOOL-01–03). Upload/capture,
 * guided crop locked to the passport ratio (Cropper.js), brightness /
 * contrast adjust, copies on A4 (default) or 4R with cut guides, one-tap
 * print-ready PDF export (jsPDF). Preview/crop never count; the export
 * button saves + counts exactly once (passport.js).
 */
?>
<?= View::partial('shop/tools/_tool_header', get_defined_vars()) ?>

<div class="card mb-4 p-4" data-cdn-warning hidden>
    <p class="text-sm font-semibold"><?= esc(t('tools.cdn_failed')) ?></p>
    <p class="text-sm opacity-70"><?= esc(t('tools.cdn_failed_hint')) ?></p>
</div>

<div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
    <section class="card p-4">
        <h2 class="mb-3 font-semibold"><?= esc(t('tools.passport_upload')) ?></h2>
        <label class="btn-secondary mb-3 inline-flex cursor-pointer">
            <?= icon('lucide', 'upload', 20) ?> <?= esc(t('tools.choose_photo')) ?>
            <input type="file" id="passport-file" accept="image/*" capture="environment" class="hidden">
        </label>
        <div id="passport-crop-wrap" class="mb-3 hidden">
            <img id="passport-img" alt="" class="max-h-[420px] w-full object-contain">
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="text-sm font-semibold" for="passport-preset"><?= esc(t('tools.passport_preset')) ?></label>
                <select id="passport-preset" class="form-input">
                    <?php foreach ($presets as $preset): ?>
                        <option value="<?= esc($preset['key']) ?>" data-w="<?= (int) $preset['w_mm'] ?>" data-h="<?= (int) $preset['h_mm'] ?>"><?= esc($preset['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="text-sm font-semibold" for="passport-sheet"><?= esc(t('tools.passport_sheet')) ?></label>
                <select id="passport-sheet" class="form-input">
                    <?php foreach ($sheet_sizes as $size): ?>
                        <option value="<?= esc($size) ?>"<?= $size === 'A4' ? ' selected' : '' ?>><?= esc($size) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="text-sm font-semibold" for="passport-copies"><?= esc(t('tools.passport_copies')) ?></label>
                <input type="number" id="passport-copies" class="form-input" min="1" max="40" value="8">
            </div>
            <div>
                <label class="text-sm font-semibold" for="passport-brightness"><?= esc(t('tools.brightness')) ?> (<span id="brightness-val">100</span>%)</label>
                <input type="range" id="passport-brightness" min="50" max="150" value="100" class="w-full">
                <label class="text-sm font-semibold" for="passport-contrast"><?= esc(t('tools.contrast')) ?> (<span id="contrast-val">100</span>%)</label>
                <input type="range" id="passport-contrast" min="50" max="150" value="100" class="w-full">
            </div>
        </div>
        <p class="mt-3 text-xs opacity-70"><?= esc(t('tools.passport_ratio_note')) ?></p>
    </section>

    <section class="card p-4">
        <h2 class="mb-3 font-semibold"><?= esc(t('tools.preview')) ?></h2>
        <div id="passport-preview" class="mx-auto flex min-h-[280px] items-center justify-center border border-dashed p-2 text-sm opacity-70" style="background:#fff;color:#1B1713;max-width:420px;">
            <?= esc(t('tools.preview_empty')) ?>
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
            <button type="button" id="passport-export" class="btn-primary" data-save-url="<?= esc(url('shop/tools/passport/save')) ?>" <?= (!empty($is_locked) || !empty($is_exhausted)) ? 'disabled' : '' ?>>
                <?= icon('lucide', 'file-down', 20) ?> <?= esc(t('tools.export_pdf')) ?>
            </button>
            <button type="button" id="passport-print" class="btn-secondary"><?= icon('lucide', 'printer', 20) ?> <?= esc(t('tools.print')) ?></button>
        </div>
        <p id="passport-status" class="mt-3 text-sm" role="status"></p>
    </section>
</div>

<?php if (!empty($saved)): ?>
<section class="card mt-4 p-4">
    <h2 class="mb-2 font-semibold"><?= esc(t('tools.saved_outputs')) ?></h2>
    <ul class="list-disc pl-5 text-sm">
        <?php foreach ($saved as $row): ?>
            <li><?= esc($row['title'] ?? t('tools.passport_title')) ?> — <?= esc(format_date($row['created_at'] ?? null)) ?> <?= !empty($row['customer_name']) ? '— ' . esc($row['customer_name']) : '' ?></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="<?= esc(asset('js/tools/cropper-init.js')) ?>"></script>
<script src="<?= esc(asset('js/tools/passport.js')) ?>"></script>
