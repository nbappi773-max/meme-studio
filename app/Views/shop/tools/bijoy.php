<?php
/**
 * Meme Studio — Bijoy–Unicode converter (M4, FR-TOOL-13/14).
 * Text converts live in the browser (bijoy.js, same table as the server);
 * .docx converts on the server with a mandatory side-by-side preview
 * before the shop confirms the download. Copying text does not count;
 * a downloaded .txt / confirmed .docx counts one use (FR-TOOL-22).
 */
?>
<h1 class="mb-1 text-2xl font-bold"><?= esc($title) ?></h1>
<p class="mb-4 text-sm opacity-80"><?= esc(t('tools.bijoy_hint')) ?></p>

<?php require BASE_PATH . '/app/Views/shop/tools/_tool_header.php'; ?>

<div id="bijoy-app"
     data-csrf="<?= esc(csrf_token()) ?>"
     data-convert-url="<?= esc(url('shop/tools/bijoy/convert-text')) ?>"
     data-save-text-url="<?= esc(url('shop/tools/bijoy/save-text')) ?>"
     data-docx-url="<?= esc(url('shop/tools/bijoy/convert-docx')) ?>"
     data-confirm-url="<?= esc(url('shop/tools/bijoy/confirm-docx')) ?>">

    <section class="card mb-4 p-4" aria-labelledby="bijoy-text-heading">
        <h2 id="bijoy-text-heading" class="mb-3 text-lg font-semibold"><?= esc(t('tools.bijoy_text')) ?></h2>
        <div class="flex flex-wrap gap-4" role="radiogroup" aria-label="<?= esc(t('tools.bijoy_direction')) ?>">
            <label class="flex items-center gap-2 text-sm">
                <input type="radio" name="bijoy-direction" id="bijoy-dir-b2u" value="bijoy_to_unicode" checked> <?= esc(t('tools.bijoy_b2u')) ?>
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="radio" name="bijoy-direction" id="bijoy-dir-u2b" value="unicode_to_bijoy"> <?= esc(t('tools.bijoy_u2b')) ?>
            </label>
            <button type="button" id="bijoy-swap" class="btn-ghost" aria-label="<?= esc(t('tools.bijoy_swap')) ?>"><?= icon('lucide', 'arrow-left-right', 20, t('tools.bijoy_swap')) ?></button>
        </div>

        <div class="mt-3 grid gap-3 md:grid-cols-2">
            <div>
                <label class="form-label" for="bijoy-input"><?= esc(t('tools.bijoy_input')) ?></label>
                <textarea id="bijoy-input" rows="9" class="form-input" placeholder="<?= esc(t('tools.bijoy_input_placeholder')) ?>"></textarea>
                <p class="mt-1 text-xs opacity-70"><span id="bijoy-counts">0 → 0</span></p>
            </div>
            <div>
                <label class="form-label" for="bijoy-output"><?= esc(t('tools.bijoy_output')) ?></label>
                <textarea id="bijoy-output" rows="9" readonly class="form-input"></textarea>
                <p id="bijoy-status" class="mt-1 text-xs opacity-70" aria-live="polite"></p>
            </div>
        </div>

        <label class="mt-2 flex items-center gap-2 text-sm">
            <input id="bijoy-digits" type="checkbox" checked> <?= esc(t('tools.bijoy_digits')) ?>
        </label>

        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" id="bijoy-copy" class="btn-primary"><?= icon('lucide', 'copy', 20) ?> <?= esc(t('tools.bijoy_copy')) ?></button>
            <button type="button" id="bijoy-download-txt" class="btn-primary"><?= icon('lucide', 'download', 20) ?> <?= esc(t('tools.bijoy_download_txt')) ?></button>
            <button type="button" id="bijoy-sample" class="btn-secondary"><?= esc(t('tools.bijoy_sample')) ?></button>
            <button type="button" id="bijoy-clear" class="btn-secondary"><?= esc(t('tools.bijoy_clear')) ?></button>
        </div>
        <p class="mt-2 text-xs opacity-70"><?= esc(t('tools.bijoy_limit_note')) ?></p>
    </section>

    <section class="card mb-4 p-4" aria-labelledby="bijoy-docx-heading">
        <h2 id="bijoy-docx-heading" class="mb-2 text-lg font-semibold"><?= esc(t('tools.bijoy_docx')) ?></h2>
        <p class="mb-3 text-sm opacity-80"><?= esc(t('tools.bijoy_docx_hint')) ?></p>
        <label class="form-label" for="bijoy-docx-file"><?= esc(t('tools.bijoy_docx_file')) ?></label>
        <input id="bijoy-docx-file" type="file" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document" class="form-input">
        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" id="bijoy-docx-convert" class="btn-primary" disabled><?= icon('lucide', 'file-text', 20) ?> <?= esc(t('tools.bijoy_docx_convert')) ?></button>
        </div>
        <p id="bijoy-docx-status" class="mt-2 text-sm" aria-live="polite"></p>

        <div id="bijoy-docx-preview" class="mt-4 hidden">
            <h3 class="mb-2 font-semibold"><?= esc(t('tools.bijoy_docx_preview')) ?></h3>
            <p id="bijoy-docx-method" class="mb-2 text-sm"></p>
            <p id="bijoy-docx-warning" class="flash flash-warning hidden" role="alert"></p>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr>
                        <th class="text-left"><?= esc(t('tools.bijoy_docx_orig')) ?></th>
                        <th class="text-left"><?= esc(t('tools.bijoy_docx_converted')) ?></th>
                    </tr></thead>
                    <tbody id="bijoy-docx-rows"></tbody>
                </table>
            </div>
            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" id="bijoy-docx-confirm" class="btn-primary"><?= icon('lucide', 'download', 20) ?> <?= esc(t('tools.bijoy_docx_confirm')) ?></button>
                <button type="button" id="bijoy-docx-cancel" class="btn-secondary"><?= esc(t('form.cancel')) ?></button>
            </div>
            <p class="mt-2 text-xs opacity-70"><?= esc(t('tools.bijoy_docx_check_note')) ?></p>
        </div>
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

<script src="<?= esc(asset('js/tools/bijoy.js')) ?>"></script>
