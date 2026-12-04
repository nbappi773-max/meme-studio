<?php /** Subscription + payment history with receipts (M5 — FR-PAY-04). */ ?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('billing.history_title')) ?></h1>

<section class="card mb-6 p-5" aria-labelledby="subs-heading">
    <h2 id="subs-heading" class="mb-3 text-lg font-semibold"><?= esc(t('billing.subscriptions_title')) ?></h2>
    <?php if ($subscriptions === []): ?>
        <p class="text-sm opacity-80"><?= esc(t('billing.no_subscriptions')) ?></p>
    <?php else: ?>
        <ul class="divide-y text-sm">
            <?php foreach ($subscriptions as $sub): ?>
                <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                    <span><?= esc(current_locale() === 'bn' ? (string) $sub['name_bn'] : (string) $sub['name_en']) ?> · <?= esc($sub['duration'] === '1yr' ? t('billing.duration_1yr') : t('billing.duration_6mo')) ?> · <?= esc(money($sub['amount'])) ?></span>
                    <span><?= esc(t('billing.status_' . $sub['status'])) ?> · <?= esc(format_date($sub['starts_at'], 'd M Y')) ?> → <?= esc(format_date($sub['expires_at'], 'd M Y')) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="card p-5" aria-labelledby="pays-heading">
    <h2 id="pays-heading" class="mb-3 text-lg font-semibold"><?= esc(t('billing.payments_title')) ?></h2>
    <?php if ($payments === []): ?>
        <p class="text-sm opacity-80"><?= esc(t('billing.no_payments')) ?></p>
    <?php else: ?>
        <ul class="divide-y text-sm">
            <?php foreach ($payments as $payment): ?>
                <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                    <span>
                        <?= esc(current_locale() === 'bn' ? (string) $payment['plan_name_bn'] : (string) $payment['plan_name_en']) ?> · <?= esc($payment['duration'] === '1yr' ? t('billing.duration_1yr') : t('billing.duration_6mo')) ?> · <?= esc(money($payment['amount'])) ?>
                        · <?= esc((string) ($payment['method_label'] ?? $payment['method_name'])) ?>
                        · <?= esc(t('billing.txn_id')) ?> <?= esc($payment['transaction_id']) ?>
                    </span>
                    <span class="flex flex-wrap items-center gap-2">
                        <span><?= esc(t('billing.status_' . $payment['status'])) ?></span>
                        <?php if ($payment['status'] === 'pending'): ?>
                            <span><?= esc(t('payment.waiting_verification')) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($payment['rejection_reason'])): ?>
                            <span><?= esc(t('billing.rejection_reason', ['reason' => $payment['rejection_reason']])) ?></span>
                        <?php endif; ?>
                        <?php if ($payment['status'] === 'confirmed'): ?>
                            <a class="link" href="<?= esc(url('shop/pay/receipt', ['id' => $payment['id'], 'format' => 'pdf'])) ?>"><?= esc(t('receipt.download_pdf')) ?></a>
                            <a class="link" href="<?= esc(url('shop/pay/receipt', ['id' => $payment['id'], 'format' => 'print'])) ?>"><?= esc(t('receipt.print')) ?></a>
                        <?php endif; ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <a class="btn-primary mt-4 inline-block" href="<?= esc(url('shop/billing/plans')) ?>"><?= esc(t('billing.choose_plan')) ?></a>
</section>
