<?php /** Landing footer (M7). Presenter credit is required by the PRD (D1):
 * Meme Studio is presented by OpenIntelix — https://x.com/openIntelix —
 * with the X brand icon from Font Awesome (FR-ICON-01: brand icons are FA). */
?>
<footer class="border-t border-[var(--border)] py-6">
    <div class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-3 px-4 text-sm">
        <p><strong><?= esc(t('app.name')) ?></strong> — <?= esc(t('app.tagline')) ?></p>
        <p>
            <?= esc(t('landing.presented_by')) ?>
            <a class="link" href="https://x.com/openIntelix" target="_blank" rel="noopener"><?= icon('fa', 'fa-brands fa-x-twitter', 16, 'OpenIntelix on X') ?> OpenIntelix</a>
        </p>
        <p class="text-xs opacity-70">
            <?php if (!empty($support_whatsapp)): ?><a class="link" href="https://wa.me/<?= esc(preg_replace('/[^0-9]/', '', (string) $support_whatsapp)) ?>"><?= icon('fa', 'fa-brands fa-whatsapp', 16, 'WhatsApp') ?> <?= esc($support_whatsapp) ?></a><?php endif; ?>
            <?php if (!empty($support_email)): ?><a class="link" href="mailto:<?= esc($support_email) ?>"><?= esc($support_email) ?></a><?php endif; ?>
            <a class="link" href="<?= esc(url('login')) ?>"><?= esc(t('nav.login')) ?></a>
            &middot; <a class="link" href="<?= esc(url('register')) ?>"><?= esc(t('nav.register')) ?></a>
        </p>
    </div>
</footer>
