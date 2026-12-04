<?php /** Manual payment screen (M5 — FR-PAY-01/02, D5). No gateway. */ ?>
<h1 class="mb-6 text-2xl font-bold"><?= esc(t('payment.title')) ?></h1>

<section class="card mb-6 p-5">
    <p class="text-sm"><?= esc((new Plan())->displayName($plan)) ?> · <?= esc($duration === '1yr' ? t('billing.duration_1yr') : t('billing.duration_6mo')) ?></p>
    <p class="mt-1 text-2xl font-bold"><?= esc(t('billing.amount')) ?>: <?= esc(money($amount)) ?></p>
</section>

<?php if ($method === null): ?>
    <h2 class="mb-3 text-lg font-semibold"><?= esc(t('payment.choose_method')) ?></h2>
    <div class="grid gap-3 sm:grid-cols-2">
        <?php foreach ($methods as $m): ?>
            <a class="card block p-4" href="<?= esc(url('shop/pay', ['plan' => $plan['id'], 'duration' => $duration, 'method' => $m['id']])) ?>">
                <span class="text-lg font-bold"><?= esc($m['name']) ?></span>
                <span class="mt-1 block text-sm opacity-80"><?= esc(t('payment.pay_amount', ['amount' => money($amount)])) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <section class="card mb-6 p-5" aria-labelledby="send-heading">
        <h2 id="send-heading" class="mb-2 text-lg font-semibold"><?= esc(t('payment.send_money_title', ['method' => $method['name']])) ?></h2>
        <?php if (!empty($method['receiving_number'])): ?>
            <p class="text-sm"><?= esc(t('payment.receiving_number')) ?>: <strong class="text-lg"><?= esc($method['receiving_number']) ?></strong></p>
        <?php else: ?>
            <p class="flash flash-warning"><?= esc(t('payment.method_no_number')) ?></p>
        <?php endif; ?>
        <p class="mt-1 text-sm"><?= esc(t('payment.send_exact', ['amount' => money($amount)])) ?></p>
        <?php if (!empty($method['instructions'])): ?>
            <p class="mt-2 text-sm opacity-80"><?= esc($method['instructions']) ?></p>
        <?php endif; ?>
    </section>

    <section class="card mb-6 p-5" aria-labelledby="submit-heading">
        <h2 id="submit-heading" class="mb-3 text-lg font-semibold"><?= esc(t('payment.submit_title')) ?></h2>
        <form method="post" action="<?= esc(url('shop/pay')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="plan_id" value="<?= esc((string) $plan['id']) ?>">
            <input type="hidden" name="duration" value="<?= esc($duration) ?>">
            <input type="hidden" name="payment_method_id" value="<?= esc((string) $method['id']) ?>">
            <div class="mb-4">
                <label class="form-label" for="sender_number"><?= esc(t('billing.sender_number')) ?></label>
                <input class="form-input" type="tel" id="sender_number" name="sender_number" required
                       inputmode="numeric" autocomplete="tel" placeholder="01XXXXXXXXX"
                       pattern="(\+?880|0)?1[3-9][0-9]{8}">
                <p class="mt-1 text-xs opacity-70"><?= esc(t('payment.sender_hint')) ?></p>
            </div>
            <div class="mb-4">
                <label class="form-label" for="transaction_id"><?= esc(t('billing.txn_id')) ?></label>
                <input class="form-input" type="text" id="transaction_id" name="transaction_id" required
                       maxlength="100" autocomplete="off">
                <p class="mt-1 text-xs opacity-70"><?= esc(t('payment.txn_hint')) ?></p>
            </div>
            <button class="btn-primary w-full" type="submit"><?= icon('lucide', 'send', 20) ?> <?= esc(t('payment.submit_button')) ?></button>
        </form>
    </section>
<?php endif; ?>

<?php
$pending = array_values(array_filter($pending, static fn($p) => $p['status'] === 'pending'));
if ($pending !== []):
?>
<section class="card p-5" aria-labelledby="pending-heading">
    <h2 id="pending-heading" class="mb-2 text-lg font-semibold"><?= esc(t('payment.pending_title')) ?></h2>
    <?php foreach ($pending as $p): ?>
        <p class="text-sm"><?= esc(money($p['amount'])) ?> · <?= esc((string) ($p['method_label'] ?? $p['method_name'])) ?> · <?= esc($p['transaction_id']) ?> — <?= esc(t('payment.waiting_verification')) ?></p>
    <?php endforeach; ?>
</section>
<?php endif; ?>
