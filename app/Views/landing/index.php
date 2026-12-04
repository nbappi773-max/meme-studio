<?php
/** Landing page (M7, D10). $plans (live from the plans table), $headline,
 * $subheadline, $trial_days, $trial_uses, $support_whatsapp, $support_email.
 * Bangla-first copy via t('landing.*'); prices are NEVER hard-coded here —
 * they come from $plans (see _pricing.php). */
?>
<section class="landing-hero card mb-6 p-6 text-center sm:p-10">
    <p class="mb-2 text-sm font-semibold text-[var(--accent)]"><?= esc(t('landing.presented_by')) ?> OpenIntelix</p>
    <h1 class="mx-auto mb-3 max-w-2xl text-3xl font-bold leading-tight sm:text-4xl"><?= esc($headline) ?></h1>
    <?php if ($subheadline !== ''): ?>
        <p class="mx-auto mb-5 max-w-xl text-base opacity-80"><?= esc($subheadline) ?></p>
    <?php else: ?>
        <p class="mx-auto mb-5 max-w-xl text-base opacity-80"><?= esc(t('landing.hero_sub')) ?></p>
    <?php endif; ?>
    <p class="mx-auto mb-5 max-w-xl text-sm">
        <span class="font-semibold"><?= esc(t('landing.trial_badge', ['days' => $trial_days, 'uses' => $trial_uses])) ?></span>
    </p>
    <div class="flex flex-wrap items-center justify-center gap-3">
        <a class="btn-primary" href="<?= esc(url('signup-cta')) ?>"><?= icon('lucide', 'rocket', 20) ?> <?= esc(t('landing.cta_trial')) ?></a>
        <a class="btn-secondary" href="<?= esc(url('pricing')) ?>"><?= esc(t('landing.cta_pricing')) ?></a>
    </div>
    <p class="mt-4 text-xs opacity-70"><?= esc(t('landing.no_approval')) ?></p>
</section>

<section id="how" class="mb-6">
    <h2 class="mb-3 text-center text-2xl font-bold"><?= esc(t('landing.how_title')) ?></h2>
    <ol class="landing-steps grid gap-3 sm:grid-cols-3">
        <li class="card p-4">
            <p class="mb-1 flex items-center gap-2 font-semibold"><?= icon('lucide', 'user-plus', 20) ?> <?= esc(t('landing.how_1_title')) ?></p>
            <p class="text-sm opacity-80"><?= esc(t('landing.how_1_text', ['days' => $trial_days])) ?></p>
        </li>
        <li class="card p-4">
            <p class="mb-1 flex items-center gap-2 font-semibold"><?= icon('lucide', 'wrench', 20) ?> <?= esc(t('landing.how_2_title')) ?></p>
            <p class="text-sm opacity-80"><?= esc(t('landing.how_2_text')) ?></p>
        </li>
        <li class="card p-4">
            <p class="mb-1 flex items-center gap-2 font-semibold"><?= icon('lucide', 'banknote', 20) ?> <?= esc(t('landing.how_3_title')) ?></p>
            <p class="text-sm opacity-80"><?= esc(t('landing.how_3_text')) ?></p>
        </li>
    </ol>
</section>

<?php require __DIR__ . '/_features.php'; ?>

<?php require __DIR__ . '/_pricing.php'; ?>

<section class="card mb-6 p-6 text-center">
    <h2 class="mb-2 text-2xl font-bold"><?= esc(t('landing.final_title')) ?></h2>
    <p class="mx-auto mb-4 max-w-xl text-sm opacity-80"><?= esc(t('landing.final_text', ['days' => $trial_days])) ?></p>
    <a class="btn-primary" href="<?= esc(url('signup-cta')) ?>"><?= esc(t('landing.cta_trial')) ?></a>
    <p class="mt-3 text-xs opacity-70"><?= esc(t('landing.login_hint')) ?> <a class="link" href="<?= esc(url('login')) ?>"><?= esc(t('nav.login')) ?></a></p>
</section>
