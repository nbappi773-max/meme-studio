<?php
/** Features grid (M7). Each feature is one studio capability from PRD §8;
 * icons are Lucide only (FR-ICON-01), one icon per concept (FR-ICON-02). */
$landingFeatures = [
    ['camera', 'landing.feat_passport', 'landing.feat_passport_text'],
    ['credit-card', 'landing.feat_idcard', 'landing.feat_idcard_text'],
    ['briefcase', 'landing.feat_cv', 'landing.feat_cv_text'],
    ['scroll-text', 'landing.feat_docs', 'landing.feat_docs_text'],
    ['image', 'landing.feat_govphoto', 'landing.feat_govphoto_text'],
    ['languages', 'landing.feat_bijoy', 'landing.feat_bijoy_text'],
    ['copy', 'landing.feat_pdf', 'landing.feat_pdf_text'],
    ['scaling', 'landing.feat_image', 'landing.feat_image_text'],
    ['scan-line', 'landing.feat_ocr', 'landing.feat_ocr_text'],
    ['layout-template', 'landing.feat_templates', 'landing.feat_templates_text'],
    ['users', 'landing.feat_customers', 'landing.feat_customers_text'],
    ['clipboard-list', 'landing.feat_jobs', 'landing.feat_jobs_text'],
];
?>
<section id="features" class="mb-6">
    <h2 class="mb-3 text-center text-2xl font-bold"><?= esc(t('landing.features_title')) ?></h2>
    <div class="landing-features grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($landingFeatures as [$iconName, $titleKey, $textKey]): ?>
        <article class="card p-4">
            <p class="mb-1 flex items-center gap-2 font-semibold"><?= icon('lucide', $iconName, 20) ?> <?= esc(t($titleKey)) ?></p>
            <p class="text-sm opacity-80"><?= esc(t($textKey)) ?></p>
        </article>
        <?php endforeach; ?>
    </div>
</section>
