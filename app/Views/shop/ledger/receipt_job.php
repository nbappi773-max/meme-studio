<?php /** Job receipt — browser-print view (M5 — FR-JOB-04, D9). White bg, dark text. */ ?>
<div class="card mx-auto max-w-2xl bg-white p-6 text-[#1B1713]">
    <?= $receipt_html ?>
    <div class="mt-6 flex flex-wrap gap-2">
        <button class="btn-primary" type="button" onclick="window.print()"><?= icon('lucide', 'printer', 20) ?> <?= esc(t('receipt.print')) ?></button>
        <a class="btn-secondary" href="<?= esc(url('shop/ledger/receipt', ['job' => $job['id'], 'format' => 'pdf'])) ?>"><?= esc(t('receipt.download_pdf')) ?></a>
        <a class="btn-ghost" href="<?= esc(url('shop/ledger')) ?>"><?= esc(t('nav.back')) ?></a>
    </div>
</div>
