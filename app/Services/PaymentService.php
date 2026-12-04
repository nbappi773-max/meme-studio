<?php
/**
 * Meme Studio — PaymentService (M5). Manual mobile-banking payments with
 * Admin verification (PRD §10.4, FR-PAY-01–04, FR-ADMIN-04, FR-MAIL-02,
 * decisions D5/D3). M6 calls this exact interface from the Admin queue.
 *
 * Flow: shop chooses plan + duration -> chooses an ENABLED method -> sees
 * the receiving number + the exact amount + instructions -> sends the money
 * from its own mobile banking -> submits sender number + transaction ID ->
 * saved pending immediately -> Admin verifies -> membership activates.
 * NO gateway, NO automated checkout (D5).
 *
 * Amounts are NEVER trusted from the form: the amount is always resolved
 * from the plans table (PlanService::priceFor) at submit time.
 *
 * Duplicate transaction IDs (FR-PAY-03) do NOT block submission: the
 * payment is saved with duplicate_flag = 1 so the Admin sees the flag
 * before confirming. A flag is set when the same transaction ID already
 * exists on a pending or confirmed payment; rejected submissions do not
 * count (the shop may correct and resubmit).
 *
 * Early renewal (§10.3): when a shop renews before its current paid period
 * ends, the new period starts from the current expiry when the Admin
 * setting renew_from_current_expiry is 1 (default), otherwise from the
 * confirmation date (the remaining days are then forfeited). The setting
 * is seeded by migration 005; M6 exposes it in Settings.
 */
declare(strict_types=1);

class PaymentService
{
    /** Bangladeshi mobile pattern: 01XXXXXXXXX, or +880/880 prefix. */
    public static function validSenderNumber(string $number): bool
    {
        $clean = preg_replace('/[\s\-]/', '', $number);
        return (bool) preg_match('/^(?:\+?880|0)?1[3-9]\d{8}$/', (string) $clean);
    }

    /** Payment methods the shop may choose right now (FR-PAY-01). */
    public static function enabledMethods(): array
    {
        return Database::fetchAll(
            'SELECT * FROM payment_methods WHERE is_enabled = 1 ORDER BY display_order ASC, id ASC'
        );
    }

    public static function findMethod(int $methodId): ?array
    {
        return Database::fetchOne('SELECT * FROM payment_methods WHERE id = :id', ['id' => $methodId]);
    }

    /**
     * Submit a manual payment (FR-PAY-02). Validates plan + method from the
     * DB, resolves the amount from the DB (never the form), stores status
     * 'pending', flags a duplicate transaction ID instead of blocking it,
     * and notifies the shop (email payment_received + in-app notice).
     * Returns the new payment id.
     *
     * @throws InvalidArgumentException on bad plan / duration / method /
     *         sender number / transaction ID.
     */
    public static function submit(
        int $shopId,
        int $planId,
        string $duration,
        int $methodId,
        string $senderNumber,
        string $txnId
    ): int {
        $plan = PlanService::find($planId);
        if ($plan === null) {
            throw new InvalidArgumentException('Plan not found.');
        }
        if ((int) $plan['is_active'] !== 1) {
            throw new InvalidArgumentException('This plan is no longer available.');
        }
        if (!in_array($duration, PlanService::DURATIONS, true)) {
            throw new InvalidArgumentException('Unknown plan duration.');
        }
        $method = self::findMethod($methodId);
        if ($method === null) {
            throw new InvalidArgumentException('Payment method not found.');
        }
        if ((int) $method['is_enabled'] !== 1) {
            // A switched-off method disappears from the payment screen (FR-PAY-01);
            // a direct POST for it must fail the same way.
            throw new InvalidArgumentException('This payment method is currently disabled.');
        }
        $senderNumber = trim($senderNumber);
        if (!self::validSenderNumber($senderNumber)) {
            throw new InvalidArgumentException('Please enter a valid Bangladeshi mobile number (01XXXXXXXXX).');
        }
        $txnId = trim($txnId);
        if ($txnId === '' || mb_strlen($txnId) > 100) {
            throw new InvalidArgumentException('Please enter the transaction ID from your mobile banking app.');
        }

        $amount = PlanService::priceFor($plan, $duration);
        $duplicate = Payment::duplicateExists($txnId) ? 1 : 0;

        $paymentId = (new Payment())->create([
            'shop_id' => $shopId,
            'plan_id' => $planId,
            'duration' => $duration,
            'amount' => $amount,
            'payment_method_id' => $methodId,
            'method_name' => (string) $method['name'],
            'sender_number' => $senderNumber,
            'transaction_id' => $txnId,
            'status' => 'pending',
            'duplicate_flag' => $duplicate,
        ]);

        $shop = (new Shop())->find($shopId);
        $owner = TrialService::shopOwner($shopId);
        if ($owner !== null) {
            MailService::sendWithNotice(
                $shopId,
                (string) $owner['email'],
                'payment_received',
                [
                    'name' => (string) $owner['name'],
                    'amount' => money($amount),
                    'plan' => (new Plan())->displayName($plan),
                    'duration' => PlanService::durationLabel($duration),
                ],
                'payment',
                t('payment.submitted_title'),
                t('payment.submitted_body', [
                    'amount' => money($amount),
                    'plan' => (new Plan())->displayName($plan),
                    'method' => (string) $method['name'],
                    'txn' => $txnId,
                ])
            );
        }
        Activity::log($owner !== null ? (int) $owner['id'] : null, 'payments.submit', 'payment', $paymentId,
            'shop ' . $shopId . ' | ' . ($plan['slug'] ?? $planId) . ' ' . $duration . ' | '
            . money($amount) . ' via ' . $method['name'] . ' | txn ' . $txnId
            . ($duplicate ? ' | DUPLICATE FLAG' : ''));
        return $paymentId;
    }

    /**
     * Confirm a pending payment (FR-ADMIN-04). Activates or extends the
     * subscription immediately, lifts the trial caps (feature_usage reset —
     * see TrialService::resetUsageOnPayment), sends the payment_verified
     * email with the new expiry + in-app notice, and logs the activity.
     * IDEMPOTENT: confirming an already-confirmed payment returns its
     * subscription id without extending anything a second time.
     * Returns the subscription id.
     *
     * @throws InvalidArgumentException when the payment does not exist or
     *         was rejected (a rejected payment can never be confirmed — the
     *         shop must submit a fresh payment).
     */
    public static function confirm(int $paymentId, int $adminId): int
    {
        $payment = (new Payment())->find($paymentId);
        if ($payment === null) {
            throw new InvalidArgumentException('Payment not found.');
        }
        if ($payment['status'] === 'confirmed') {
            return (int) ($payment['subscription_id'] ?? 0);
        }
        if ($payment['status'] === 'rejected') {
            throw new InvalidArgumentException('A rejected payment cannot be confirmed. Ask the shop to submit a new payment.');
        }
        $plan = PlanService::find((int) $payment['plan_id']);
        if ($plan === null) {
            throw new InvalidArgumentException('The plan for this payment no longer exists.');
        }

        $shopId = (int) $payment['shop_id'];
        $duration = (string) $payment['duration'];
        $months = PlanService::durationMonths($duration);
        // Amount is re-resolved from the DB at confirm time as well, so a
        // price change between submit and confirm never pays the old price
        // forward: the subscription stores the price in force at confirmation.
        $amount = PlanService::priceFor($plan, $duration);

        Database::beginTransaction();
        try {
            $existing = (new Subscription())->activeForShop($shopId);
            // Early-renewal base (§10.3): from current expiry when the
            // setting is on and the shop is still paid up, else from now.
            $renewFromExpiry = Settings::getBool('renew_from_current_expiry', true);
            $base = time();
            if ($renewFromExpiry && $existing !== null && strtotime($existing['expires_at']) > time()) {
                $base = strtotime($existing['expires_at']);
            }
            $startsAt = date('Y-m-d H:i:s', $base);
            $expiresAt = date('Y-m-d H:i:s', strtotime($startsAt . ' +' . $months . ' months'));

            if ($existing !== null && (int) $existing['plan_id'] === (int) $plan['id']) {
                // Same plan, renewing: extend the live row in place.
                $subscriptionId = (int) $existing['id'];
                (new Subscription())->update($subscriptionId, [
                    'duration' => $duration,
                    'amount' => $amount,
                    'starts_at' => $existing['starts_at'],
                    'expires_at' => $expiresAt,
                    'status' => 'active',
                ]);
            } else {
                // New plan, or first paid period: close any live row (its
                // remaining time is carried into the new row via $base when
                // renew-from-expiry is on) and open a fresh period row.
                if ($existing !== null) {
                    (new Subscription())->markExpired((int) $existing['id']);
                }
                $subscriptionId = (new Subscription())->create([
                    'shop_id' => $shopId,
                    'plan_id' => (int) $plan['id'],
                    'duration' => $duration,
                    'amount' => $amount,
                    'starts_at' => $startsAt,
                    'expires_at' => $expiresAt,
                    'status' => 'active',
                ]);
            }

            (new Payment())->markConfirmed($paymentId, $subscriptionId, $adminId);
            (new Shop())->update($shopId, [
                'current_plan_id' => (int) $plan['id'],
                'subscription_expires_at' => $expiresAt,
            ]);

            // Paying removes the per-feature trial caps (§10.3).
            TrialService::resetUsageOnPayment($shopId);

            Database::commit();
        } catch (Throwable $e) {
            Database::rollBack();
            throw $e;
        }

        $owner = TrialService::shopOwner($shopId);
        if ($owner !== null) {
            MailService::sendWithNotice(
                $shopId,
                (string) $owner['email'],
                'payment_verified',
                [
                    'name' => (string) $owner['name'],
                    'amount' => money($amount),
                    'plan' => (new Plan())->displayName($plan),
                    'expires' => $expiresAt,
                ],
                'payment',
                t('payment.verified_title'),
                t('payment.verified_body', [
                    'plan' => (new Plan())->displayName($plan),
                    'date' => $expiresAt,
                ])
            );
        }
        Activity::log($adminId, 'payments.confirm', 'payment', $paymentId,
            'shop ' . $shopId . ' | ' . ($plan['slug'] ?? $plan['id']) . ' ' . $duration . ' | '
            . money($amount) . ' | active until ' . $expiresAt);
        return $subscriptionId;
    }

    /**
     * Reject a pending payment (FR-ADMIN-04). $reason is REQUIRED —
     * InvalidArgumentException when empty. The row stays visible with the
     * reason (never deleted, FR-PAY-03); the shop is notified in its panel
     * and by email so it can correct and resubmit. Idempotent for an
     * already-rejected payment; a confirmed payment can never be rejected.
     */
    public static function reject(int $paymentId, int $adminId, string $reason): void
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new InvalidArgumentException('A rejection reason is required.');
        }
        $payment = (new Payment())->find($paymentId);
        if ($payment === null) {
            throw new InvalidArgumentException('Payment not found.');
        }
        if ($payment['status'] === 'rejected') {
            return;
        }
        if ($payment['status'] === 'confirmed') {
            throw new InvalidArgumentException('A confirmed payment cannot be rejected.');
        }
        (new Payment())->markRejected($paymentId, $adminId, $reason);

        $shopId = (int) $payment['shop_id'];
        $owner = TrialService::shopOwner($shopId);
        if ($owner !== null) {
            MailService::sendWithNotice(
                $shopId,
                (string) $owner['email'],
                'payment_rejected',
                ['name' => (string) $owner['name'], 'reason' => $reason],
                'payment',
                t('payment.rejected_title'),
                t('payment.rejected_body', ['reason' => $reason])
            );
        }
        Activity::log($adminId, 'payments.reject', 'payment', $paymentId,
            'shop ' . $shopId . ' | reason: ' . $reason);
    }

    /** Admin queue rows (FR-ADMIN-04): shop, plan, duration, amount, method, sender, txn, flag. */
    public static function pendingQueue(): array
    {
        return (new Payment())->pendingQueue();
    }

    /** A shop's own payment history (FR-PAY-04). */
    public static function forShop(int $shopId, int $limit = 50): array
    {
        return (new Payment())->forShop($shopId, $limit);
    }
}
