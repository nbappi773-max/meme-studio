<?php
/** Standalone pricing page (M7, GET /pricing). Reuses the live-pricing
 * partial; the full landing page is index.php. */
?>
<?php require __DIR__ . '/_pricing.php'; ?>
<section class="card mb-6 p-6 text-center">
    <h2 class="mb-2 text-xl font-bold"><?= esc(t('landing.final_title')) ?></h2>
    <a class="btn-primary" href="<?= esc(url('signup-cta')) ?>"><?= esc(t('landing.cta_trial')) ?></a>
</section>
