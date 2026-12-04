<?php
/**
 * Meme Studio — CV builder (M3, FR-TOOL-06/07). One form, ≥4 designs from
 * the template library (category 3). Switching designs keeps the entered
 * data (the form never resets — cv.js only swaps the preview). Photo is
 * placeable on designs that support one. Export posts to cv/export
 * (server PDF, saved + one use counted); "save draft" keeps the data for
 * re-editing without counting a use.
 */
?>
<form method="post" action="<?= esc(url('shop/tools/cv/export')) ?>" id="cv-form">
<?= csrf_field() ?>
<?= View::partial('shop/tools/_tool_header', get_defined_vars()) ?>

<div class="mb-4">
    <h2 class="mb-2 font-semibold"><?= esc(t('tools.cv_design')) ?></h2>
    <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="<?= esc(t('tools.cv_design')) ?>">
        <?php foreach ($designs as $design): ?>
            <button type="button" class="cv-design-btn btn-secondary<?= (int) $design['id'] === (int) $selected_design_id ? ' cv-design-active' : '' ?>"
                data-design-id="<?= (int) $design['id'] ?>" data-supports-photo="<?= !empty($design['supports_photo']) ? '1' : '0' ?>"
                aria-pressed="<?= (int) $design['id'] === (int) $selected_design_id ? 'true' : 'false' ?>">
                <?= esc(Template::displayName($design)) ?>
            </button>
        <?php endforeach; ?>
    </div>
    <input type="hidden" name="design_id" id="cv-design-id" value="<?= (int) $selected_design_id ?>">
</div>

<div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
    <section class="card p-4">
        <h2 class="mb-3 font-semibold"><?= esc(t('tools.cv_details')) ?></h2>
        <?php $cv = $load_data ?? []; ?>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div><label class="text-sm font-semibold" for="cv-full_name"><?= esc(t('tools.cv_full_name')) ?> *</label>
                <input id="cv-full_name" name="full_name" class="form-input" required value="<?= esc($cv['full_name'] ?? old('full_name')) ?>"></div>
            <div><label class="text-sm font-semibold" for="cv-title"><?= esc(t('tools.cv_title_field')) ?></label>
                <input id="cv-title" name="title" class="form-input" value="<?= esc($cv['title'] ?? old('title')) ?>"></div>
            <div><label class="text-sm font-semibold" for="cv-phone"><?= esc(t('tools.cv_phone')) ?></label>
                <input id="cv-phone" name="phone" class="form-input" value="<?= esc($cv['phone'] ?? old('phone')) ?>"></div>
            <div><label class="text-sm font-semibold" for="cv-email"><?= esc(t('tools.cv_email')) ?></label>
                <input id="cv-email" name="email" type="email" class="form-input" value="<?= esc($cv['email'] ?? old('email')) ?>"></div>
            <div class="sm:col-span-2"><label class="text-sm font-semibold" for="cv-address"><?= esc(t('tools.cv_address')) ?></label>
                <input id="cv-address" name="address" class="form-input" value="<?= esc($cv['address'] ?? old('address')) ?>"></div>
            <div class="sm:col-span-2"><label class="text-sm font-semibold" for="cv-summary"><?= esc(t('tools.cv_summary')) ?></label>
                <textarea id="cv-summary" name="summary" rows="3" class="form-input"><?= esc($cv['summary'] ?? old('summary')) ?></textarea></div>
            <div class="sm:col-span-2"><label class="text-sm font-semibold" for="cv-skills"><?= esc(t('tools.cv_skills')) ?></label>
                <textarea id="cv-skills" name="skills" rows="2" class="form-input" placeholder="<?= esc(t('tools.cv_skills_hint')) ?>"><?= esc(is_array($cv['skills'] ?? null) ? implode("\n", $cv['skills']) : ($cv['skills'] ?? '')) ?></textarea></div>
        </div>

        <h3 class="mb-2 mt-4 font-semibold"><?= esc(t('tools.cv_education')) ?></h3>
        <?php for ($i = 0; $i < 2; $i++): $ed = $cv['education'][$i] ?? []; ?>
        <div class="mb-2 grid grid-cols-1 gap-2 sm:grid-cols-3">
            <input name="education[<?= $i ?>][degree]" class="form-input" placeholder="<?= esc(t('tools.cv_degree')) ?>" value="<?= esc($ed['degree'] ?? '') ?>">
            <input name="education[<?= $i ?>][institution]" class="form-input" placeholder="<?= esc(t('tools.cv_institution')) ?>" value="<?= esc($ed['institution'] ?? '') ?>">
            <input name="education[<?= $i ?>][year]" class="form-input" placeholder="<?= esc(t('tools.cv_year')) ?>" value="<?= esc($ed['year'] ?? '') ?>">
        </div>
        <?php endfor; ?>

        <h3 class="mb-2 mt-4 font-semibold"><?= esc(t('tools.cv_experience')) ?></h3>
        <?php for ($i = 0; $i < 2; $i++): $ex = $cv['experience'][$i] ?? []; ?>
        <div class="mb-2 grid grid-cols-1 gap-2 sm:grid-cols-3">
            <input name="experience[<?= $i ?>][role]" class="form-input" placeholder="<?= esc(t('tools.cv_role')) ?>" value="<?= esc($ex['role'] ?? '') ?>">
            <input name="experience[<?= $i ?>][company]" class="form-input" placeholder="<?= esc(t('tools.cv_company')) ?>" value="<?= esc($ex['company'] ?? '') ?>">
            <input name="experience[<?= $i ?>][period]" class="form-input" placeholder="<?= esc(t('tools.cv_period')) ?>" value="<?= esc($ex['period'] ?? '') ?>">
        </div>
        <?php endfor; ?>

        <div class="mt-4" id="cv-photo-block">
            <label class="text-sm font-semibold" for="cv-photo-file"><?= esc(t('tools.cv_photo')) ?></label>
            <input type="file" id="cv-photo-file" accept="image/*" capture="environment" class="form-input">
            <div id="cv-photo-wrap" class="mt-2 hidden"><img id="cv-photo-img" alt="" class="max-h-[240px]"></div>
            <input type="hidden" name="photo_data" id="cv-photo-data" value="<?= esc($cv['photo'] ?? '') ?>">
            <p class="mt-1 text-xs opacity-70"><?= esc(t('tools.cv_photo_hint')) ?></p>
        </div>
    </section>

    <section class="card p-4">
        <h2 class="mb-3 font-semibold"><?= esc(t('tools.preview')) ?></h2>
        <div id="cv-preview" class="min-h-[280px] border p-3 text-sm" style="background:#fff;color:#1B1713;">
            <?= esc(t('tools.preview_empty')) ?>
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
            <button type="submit" class="btn-primary" <?= (!empty($is_locked) || !empty($is_exhausted)) ? 'disabled' : '' ?>>
                <?= icon('lucide', 'file-down', 20) ?> <?= esc(t('tools.export_pdf')) ?>
            </button>
            <button type="submit" formaction="<?= esc(url('shop/tools/cv/save-draft')) ?>" class="btn-secondary" <?= !empty($is_locked) ? 'disabled' : '' ?>>
                <?= icon('lucide', 'save', 20) ?> <?= esc(t('tools.cv_save_draft')) ?>
            </button>
            <button type="button" id="cv-print" class="btn-secondary"><?= icon('lucide', 'printer', 20) ?> <?= esc(t('tools.print')) ?></button>
        </div>
        <p class="mt-3 text-xs opacity-70"><?= esc(t('tools.cv_export_hint')) ?></p>
    </section>
</div>
</form>

<?php if (!empty($saved)): ?>
<section class="card mt-4 p-4">
    <h2 class="mb-2 font-semibold"><?= esc(t('tools.saved_outputs')) ?></h2>
    <ul class="list-disc pl-5 text-sm">
        <?php foreach ($saved as $row): ?>
            <li><a class="underline" href="<?= esc(url('shop/tools/cv', ['load_output' => (int) $row['id']])) ?>"><?= esc($row['title'] ?? t('tools.cv_title')) ?></a> — <?= esc(format_date($row['created_at'] ?? null)) ?></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<script type="application/json" id="cv-designs-json"><?= json_encode(array_map(static fn(array $d): array => ['id' => (int) $d['id'], 'html' => $d['layout_html'], 'supports_photo' => !empty($d['supports_photo'])], $designs), JSON_UNESCAPED_UNICODE) ?></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
<script src="<?= esc(asset('js/tools/cropper-init.js')) ?>"></script>
<script src="<?= esc(asset('js/tools/cv.js')) ?>"></script>
