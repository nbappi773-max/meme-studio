<?php /** Shop dashboard (FR-SHOP-03, PRD §7.1). $shop, $stats, $storage, $uses_remaining, $tools, $announcements, $notices, $recent_jobs. */ ?>
<h1 class="mb-1 text-2xl font-bold"><?= esc($shop['name'] ?? t('dashboard.title')) ?></h1>
<p class="mb-6 text-sm opacity-70">
    <?php if (!empty($is_trial)): ?>
        <?= esc($days_remaining === 1 ? t('trial.days_remaining_one') : t('trial.days_remaining', ['days' => $days_remaining])) ?>
    <?php elseif (!empty($is_paid)): ?>
        <?= esc(t('trial.subscription_active', ['date' => format_date($shop['subscription_expires_at'] ?? null, 'd M Y')])) ?>
    <?php elseif (!empty($is_locked)): ?>
        <strong><?= esc(t('trial.locked_title')) ?></strong>
    <?php endif; ?>
</p>

<?php if (!empty($storage_full)): ?>
    <div class="flash flash-error" role="alert"><?= esc(t('dashboard.storage_full')) ?></div>
<?php elseif (!empty($storage_warning)): ?>
    <div class="flash flash-warning" role="alert"><?= esc(t('dashboard.storage_warning')) ?></div>
<?php endif; ?>

<section class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-4" aria-label="<?= esc(t('dashboard.title')) ?>">
    <div class="card p-4">
        <p class="text-sm opacity-70"><?= icon('lucide', 'clipboard-list', 20) ?> <?= esc(t('dashboard.today_jobs')) ?></p>
        <p class="text-3xl font-bold"><?= (int) $stats['today_jobs'] ?></p>
    </div>
    <div class="card p-4">
        <p class="text-sm opacity-70"><?= icon('lucide', 'clock', 20) ?> <?= esc(t('dashboard.pending_jobs')) ?></p>
        <p class="text-3xl font-bold"><?= (int) $stats['pending_jobs'] ?></p>
    </div>
    <div class="card p-4">
        <p class="text-sm opacity-70"><?= icon('lucide', 'package-check', 20) ?> <?= esc(t('dashboard.ready_jobs')) ?></p>
        <p class="text-3xl font-bold"><?= (int) $stats['ready_jobs'] ?></p>
    </div>
    <div class="card p-4">
        <p class="text-sm opacity-70"><?= icon('lucide', 'banknote', 20) ?> <?= esc(t('dashboard.today_income')) ?></p>
        <p class="text-3xl font-bold"><?= esc(money($stats['today_income'])) ?></p>
        <?php if ($stats['total_due'] > 0): ?><p class="text-sm opacity-70"><?= esc(t('cust.total_due')) ?>: <?= esc(money($stats['total_due'])) ?></p><?php endif; ?>
    </div>
</section>

<section class="card mb-6 p-5" aria-labelledby="search-heading">
    <h2 id="search-heading" class="mb-2 text-lg font-semibold"><?= esc(t('dashboard.quick_search')) ?></h2>
    <form method="get" action="<?= esc(url('shop/customers')) ?>" class="flex flex-col gap-2 sm:flex-row">
        <label class="sr-only" for="dash-q"><?= esc(t('dashboard.quick_search')) ?></label>
        <input class="form-input flex-1" id="dash-q" name="q" type="search" placeholder="<?= esc(t('dashboard.quick_search_placeholder')) ?>" autocomplete="off">
        <button type="submit" class="btn-primary"><?= icon('lucide', 'search', 20) ?> <?= esc(t('form.search')) ?></button>
    </form>
    <p class="mt-3 flex flex-wrap gap-2">
        <a class="btn-secondary" href="<?= esc(url('shop/customers/create')) ?>"><?= icon('lucide', 'user-plus', 20) ?> <?= esc(t('cust.add')) ?></a>
        <a class="btn-secondary" href="<?= esc(url('shop/jobs/create')) ?>"><?= icon('lucide', 'plus', 20) ?> <?= esc(t('job.new')) ?></a>
        <a class="btn-secondary" href="<?= esc(url('shop/jobs')) ?>"><?= icon('lucide', 'clipboard-list', 20) ?> <?= esc(t('job.queue')) ?></a>
    </p>
</section>

<section class="card mb-6 p-5" aria-labelledby="storage-heading">
    <h2 id="storage-heading" class="mb-2 text-lg font-semibold"><?= esc(t('dashboard.storage_used')) ?></h2>
    <p class="text-sm">
        <?= esc(FileStorageService::humanSize((int) $storage['used'])) ?>
        <?php if ($storage['limit'] > 0): ?> / <?= esc(FileStorageService::humanSize((int) $storage['limit'])) ?> (<?= esc((string) $storage['percent']) ?>%)<?php else: ?> — <?= esc(t('dashboard.unlimited')) ?><?php endif; ?>
        <?php if (!empty($storage['plan'])): ?> · <?= esc(current_locale() === 'bn' ? (string) $storage['plan']['name_bn'] : (string) $storage['plan']['name_en']) ?><?php endif; ?>
    </p>
    <?php if ($storage['limit'] > 0): ?>
    <div class="mt-2 h-3 w-full overflow-hidden rounded-full" style="background: var(--hatch-widget-surface-muted)" role="progressbar" aria-valuenow="<?= esc((string) $storage['percent']) ?>" aria-valuemin="0" aria-valuemax="100">
        <div class="h-full rounded-full" style="width: <?= esc((string) min(100, (float) $storage['percent'])) ?>%; background: <?= (float) $storage['percent'] >= 90 ? '#C0392B' : 'var(--ember)' ?>"></div>
    </div>
    <?php endif; ?>
</section>

<?php if (!empty($announcements)): ?>
<section class="card mb-6 p-5" aria-labelledby="ann-heading">
    <h2 id="ann-heading" class="mb-2 text-lg font-semibold"><?= esc(t('dashboard.announcements')) ?></h2>
    <?php foreach ($announcements as $ann): ?>
        <div class="mb-2 border-b pb-2 last:border-0 last:pb-0">
            <p class="font-semibold"><?= esc(current_locale() === 'bn' ? (string) $ann['title_bn'] : (string) $ann['title_en']) ?></p>
            <p class="text-sm opacity-80"><?= esc(current_locale() === 'bn' ? (string) ($ann['body_bn'] ?? '') : (string) ($ann['body_en'] ?? '')) ?></p>
        </div>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<?php if (!empty($notices)): ?>
<section class="card mb-6 p-5" aria-labelledby="notices-heading">
    <h2 id="notices-heading" class="mb-2 text-lg font-semibold"><?= esc(t('dashboard.notices')) ?></h2>
    <?php foreach ($notices as $notice): ?>
        <p class="mb-1 text-sm"><strong><?= esc($notice['title']) ?></strong> — <?= esc($notice['body']) ?></p>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<section class="card mb-6 p-5" aria-labelledby="uses-heading">
    <h2 id="uses-heading" class="mb-2 text-lg font-semibold"><?= esc(t('dashboard.trial_uses')) ?></h2>
    <?php if (!empty($is_paid)): ?>
        <p class="text-sm"><?= esc(t('dashboard.unlimited')) ?></p>
    <?php else: ?>
        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
            <?php foreach ($tools as $tool): $key = (string) $tool['key']; $left = (int) ($uses_remaining[$key] ?? $trialLimit); ?>
            <p class="flex items-center justify-between gap-2 text-sm">
                <span><?= icon('lucide', (string) ($tool['icon_name'] ?? 'wrench'), 16) ?> <?= esc(ToolsRegistry::displayName($tool)) ?></span>
                <span class="<?= $left <= 0 ? 'font-bold' : '' ?>"><?= $left <= 0 ? esc(t('trial.uses_exhausted', ['total' => $trialLimit])) : esc(t('trial.uses_remaining', ['remaining' => $left, 'total' => $trialLimit])) ?></span>
            </p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="card p-5" aria-labelledby="recent-heading">
    <h2 id="recent-heading" class="mb-3 text-lg font-semibold"><?= esc(t('dashboard.recent_jobs')) ?></h2>
    <?php if ($recentJobs === []): ?>
        <p class="text-sm opacity-70"><?= esc(t('dashboard.no_jobs_today')) ?></p>
    <?php else: ?>
        <ul class="flex flex-col gap-2">
            <?php foreach ($recentJobs as $job): ?>
            <li class="flex flex-wrap items-center justify-between gap-2 border-b pb-2 text-sm last:border-0 last:pb-0">
                <span><a class="link" href="<?= esc(url('shop/jobs/view', ['id' => $job['id']])) ?>"><?= esc($job['job_number']) ?></a> — <?= esc($job['customer_name']) ?> · <?= esc(money($job['total'])) ?></span>
                <span><?= esc(Job::statusLabel((string) $job['status'])) ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <p class="mt-3"><a class="link" href="<?= esc(url('shop/jobs')) ?>"><?= esc(t('common.view_all')) ?></a></p>
    <?php endif; ?>
</section>
