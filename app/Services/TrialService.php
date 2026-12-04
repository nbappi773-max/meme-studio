<?php
/**
 * Meme Studio — TrialService (M5). Trial lifecycle (§10.3, D4/D13,
 * FR-SHOP-03/04, FR-TOOL-22, FR-MAIL-02).
 *
 *  - Trial starts at registration (M1 AuthController), lasts trial_days
 *    (Admin setting, default 7). Changing the setting affects FUTURE
 *    signups only — never retroactively (§10.3).
 *  - During the trial the shop gets the Pro feature set (D4) with EVERY
 *    feature capped at trial_uses_per_feature (default 15, Admin setting).
 *    One use = one completed output (FR-TOOL-22); counting itself lives in
 *    M1 FeatureUsage — this service only reports status and resets on payment.
 *  - Last-2-days reminder: a trial_ending email + in-app notice is sent
 *    once per day at most (guarded by the notices table, see
 *    reminderState()), never spammed.
 *  - On expiry without payment the shop enters the locked state (M1
 *    TrialGuard). transitionToLocked() expires stale subscription rows,
 *    sends the subscription_expired email + notice exactly once, and logs
 *    the transition. Sign-in still works; data stays read-only (§10.3).
 *  - Admin manual extend (trial or paid period) requires a reason, which is
 *    stored in the activity log and in the notice sent to the shop.
 *
 * FEATURE_USAGE RESET RULE (M5 decision, M1 assumption resolved):
 * M1's FeatureUsage counts per shop+tool with no period reset, and
 * remaining() already returns unlimited for paid shops. The reset rule is:
 * when a payment is confirmed (PaymentService::confirm) ALL feature_usage
 * rows for that shop are DELETED (resetUsageOnPayment()). This is safe
 * because a trial never restarts — once paid, the counters can never
 * matter again, and if the subscription later expires the shop is locked,
 * not back on trial. Extending a trial does NOT reset the counters: the
 * trial continues, so the 15-use caps persist across the extension.
 */
declare(strict_types=1);

class TrialService
{
    /** Days in the last-2-days reminder window (§10.3). */
    public const REMINDER_WINDOW_DAYS = 2;

    /** Owner user row for a shop (for email + notices). */
    public static function shopOwner(int $shopId): ?array
    {
        $shop = (new Shop())->find($shopId);
        if ($shop === null || empty($shop['owner_user_id'])) {
            return null;
        }
        return (new User())->find((int) $shop['owner_user_id']);
    }

    /**
     * Full trial/subscription status for a shop, for dashboards and the
     * billing screens (FR-SHOP-03). Never throws when the shop is missing.
     */
    public static function status(int $shopId): array
    {
        $shop = (new Shop())->find($shopId);
        if ($shop === null) {
            return [
                'state' => 'unknown', 'is_trial' => false, 'is_paid' => false,
                'is_locked' => true, 'days_remaining' => 0,
                'trial_ends_at' => null, 'subscription' => null,
                'subscription_expires_at' => null, 'plan' => null,
            ];
        }
        $isPaid = TrialGuard::hasActiveSubscription($shop);
        $isTrial = TrialGuard::isOnTrial($shop);
        $subscription = $isPaid ? (new Subscription())->activeForShop($shopId) : null;
        $state = $isPaid ? 'active' : ($isTrial ? 'trial' : 'locked');
        return [
            'state' => $state,
            'is_trial' => $isTrial,
            'is_paid' => $isPaid,
            'is_locked' => $state === 'locked',
            'days_remaining' => TrialGuard::daysRemaining($shop),
            'trial_ends_at' => $shop['trial_ends_at'],
            'subscription' => $subscription,
            'subscription_expires_at' => $subscription['expires_at'] ?? $shop['subscription_expires_at'],
            'plan' => PlanService::currentPlanForShop($shopId),
        ];
    }

    /** Days remaining on trial or subscription (delegates to M1 TrialGuard). */
    public static function daysRemaining(int $shopId): int
    {
        $shop = (new Shop())->find($shopId);
        return $shop !== null ? TrialGuard::daysRemaining($shop) : 0;
    }

    /**
     * Last-2-days reminder state (§10.3). in_window: on trial with <= 2
     * days left. already_sent: a trial reminder notice was created in the
     * last 24 hours (the once-a-day guard). needs_send: in window and not
     * already sent today.
     */
    public static function reminderState(int $shopId): array
    {
        $shop = (new Shop())->find($shopId);
        $days = $shop !== null ? TrialGuard::daysRemaining($shop) : 0;
        $inWindow = $shop !== null && TrialGuard::isOnTrial($shop)
            && $days <= self::REMINDER_WINDOW_DAYS && $days >= 0;
        $alreadySent = false;
        if ($inWindow) {
            $row = Database::fetchOne(
                "SELECT id FROM notices WHERE shop_id = :shop_id AND type = 'trial'
                 AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)
                 ORDER BY created_at DESC LIMIT 1",
                ['shop_id' => $shopId]
            );
            $alreadySent = $row !== null;
        }
        return [
            'in_window' => $inWindow,
            'already_sent' => $alreadySent,
            'needs_send' => $inWindow && !$alreadySent,
            'days_remaining' => $days,
        ];
    }

    /**
     * Send the trial-ending reminder (email trial_ending + in-app notice,
     * FR-MAIL-02) when the shop is in the last 2 days and no reminder went
     * out in the last 24 hours. Returns true when a reminder was sent.
     * Safe to call on every dashboard load — the guard makes it idempotent
     * for the day. Called by BillingController (shop side) and by M6/Admin.
     */
    public static function sendTrialReminder(int $shopId): bool
    {
        $state = self::reminderState($shopId);
        if (!$state['needs_send']) {
            return false;
        }
        $shop = (new Shop())->find($shopId);
        $owner = self::shopOwner($shopId);
        if ($shop === null || $owner === null) {
            return false;
        }
        $days = $state['days_remaining'];
        MailService::sendWithNotice(
            $shopId,
            (string) $owner['email'],
            'trial_ending',
            ['name' => (string) $owner['name'], 'days' => $days],
            'trial',
            t('trial.reminder_title'),
            t('trial.reminder_body', ['days' => $days, 'shop' => (string) $shop['name']])
        );
        Activity::log((int) $owner['id'], 'trial.reminder_sent', 'shop', $shopId, 'trial ends in ' . $days . ' day(s)');
        return true;
    }

    /**
     * Expiry -> locked transition (§10.3, FR-SHOP-04). Expires any active
     * subscription whose expires_at has passed, and sends the
     * subscription_expired email + notice exactly once per expiry:
     *  - paid expiry: guarded by the subscription row itself (it flips
     *    active -> expired once, so a second call is a no-op);
     *  - trial expiry: guarded by the notices table (no second 'trial'
     *    notice after trial_ends_at).
     * Returns true when a transition happened on this call.
     */
    public static function transitionToLocked(int $shopId): bool
    {
        $shop = (new Shop())->find($shopId);
        if ($shop === null) {
            return false;
        }
        $owner = self::shopOwner($shopId);
        $transitioned = false;

        // Paid subscription that has run out: flip it to expired once.
        $stale = Database::fetchAll(
            "SELECT * FROM subscriptions WHERE shop_id = :shop_id
             AND status = 'active' AND expires_at <= NOW()",
            ['shop_id' => $shopId]
        );
        foreach ($stale as $sub) {
            (new Subscription())->markExpired((int) $sub['id']);
            $transitioned = true;
            if ($owner !== null) {
                MailService::sendWithNotice(
                    $shopId,
                    (string) $owner['email'],
                    'subscription_expired',
                    ['name' => (string) $owner['name']],
                    'trial',
                    t('trial.expired_title'),
                    t('trial.expired_body', ['shop' => (string) $shop['name']])
                );
            }
            Activity::log(null, 'subscription.expired', 'subscription', (int) $sub['id'], 'shop ' . $shopId . ' subscription expired');
        }

        // Trial expiry with no subscription at all: one notice, once.
        if ($stale === [] && !TrialGuard::isOnTrial($shop) && !TrialGuard::hasActiveSubscription($shop)
            && !empty($shop['trial_ends_at']) && strtotime($shop['trial_ends_at']) <= time()) {
            $already = Database::fetchOne(
                "SELECT id FROM notices WHERE shop_id = :shop_id AND type = 'trial'
                 AND created_at >= :trial_end ORDER BY created_at DESC LIMIT 1",
                ['shop_id' => $shopId, 'trial_end' => $shop['trial_ends_at']]
            );
            if ($already === null) {
                $transitioned = true;
                if ($owner !== null) {
                    MailService::sendWithNotice(
                        $shopId,
                        (string) $owner['email'],
                        'subscription_expired',
                        ['name' => (string) $owner['name']],
                        'trial',
                        t('trial.expired_title'),
                        t('trial.expired_body', ['shop' => (string) $shop['name']])
                    );
                }
                Activity::log(null, 'trial.expired', 'shop', $shopId, 'trial ended without payment');
            }
        }
        return $transitioned;
    }

    /**
     * Admin manual trial extend (§10.3). $days must be >= 1; $reason is
     * REQUIRED (InvalidArgumentException when empty) and is recorded in the
     * activity log and in the notice to the shop. The new trial end is
     * counted from the later of now / the current trial end, so extending
     * early never shortens a running trial. Trial feature-use counters are
     * NOT reset — the trial continues (see the reset-rule note above).
     */
    public static function extendTrial(int $shopId, int $days, int $adminId, string $reason): string
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new InvalidArgumentException('A reason is required to extend a trial.');
        }
        if ($days < 1) {
            throw new InvalidArgumentException('Trial extension must be at least 1 day.');
        }
        $shop = (new Shop())->find($shopId);
        if ($shop === null) {
            throw new InvalidArgumentException('Shop not found: ' . $shopId);
        }
        $base = time();
        if (!empty($shop['trial_ends_at'])) {
            $base = max($base, strtotime($shop['trial_ends_at']));
        }
        $newEnds = date('Y-m-d H:i:s', $base + $days * 86400);
        (new Shop())->update($shopId, ['trial_ends_at' => $newEnds]);
        $owner = self::shopOwner($shopId);
        if ($owner !== null) {
            Notifier::notice(
                $shopId,
                'trial',
                t('trial.extended_title'),
                t('trial.extended_body', ['days' => $days, 'date' => $newEnds]),
                $reason
            );
            MailService::send((string) $owner['email'], 'shop_notice', [
                'name' => (string) $owner['name'],
                'notice_type' => t('trial.extended_title'),
                'notice_body' => t('trial.extended_body', ['days' => $days, 'date' => $newEnds]),
                'effective_date' => substr($newEnds, 0, 10),
            ], $shopId);
        }
        Activity::log($adminId, 'trial.extend', 'shop', $shopId, $days . ' day(s) to ' . $newEnds . ' | ' . $reason);
        return $newEnds;
    }

    /**
     * Admin manual paid-period extend (§10.3). Extends the shop's ACTIVE
     * subscription by $months from its current expiry. $reason is REQUIRED.
     * Throws when the shop has no active subscription to extend.
     */
    public static function extendSubscription(int $shopId, int $months, int $adminId, string $reason): string
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new InvalidArgumentException('A reason is required to extend a subscription.');
        }
        if ($months < 1) {
            throw new InvalidArgumentException('Subscription extension must be at least 1 month.');
        }
        $sub = (new Subscription())->activeForShop($shopId);
        if ($sub === null) {
            throw new InvalidArgumentException('Shop has no active subscription to extend.');
        }
        $newExpires = date('Y-m-d H:i:s', strtotime($sub['expires_at'] . ' +' . $months . ' months'));
        (new Subscription())->updateExpires((int) $sub['id'], $newExpires);
        (new Shop())->update($shopId, ['subscription_expires_at' => $newExpires]);
        $owner = self::shopOwner($shopId);
        if ($owner !== null) {
            Notifier::notice(
                $shopId,
                'payment',
                t('trial.extended_title'),
                t('trial.subscription_extended_body', ['months' => $months, 'date' => $newExpires]),
                $reason
            );
            MailService::send((string) $owner['email'], 'shop_notice', [
                'name' => (string) $owner['name'],
                'notice_type' => t('trial.extended_title'),
                'notice_body' => t('trial.subscription_extended_body', ['months' => $months, 'date' => $newExpires]),
                'effective_date' => substr($newExpires, 0, 10),
            ], $shopId);
        }
        Activity::log($adminId, 'subscription.extend', 'subscription', (int) $sub['id'], $months . ' month(s) to ' . $newExpires . ' | ' . $reason);
        return $newExpires;
    }

    /**
     * THE feature-usage reset (see the header note). Deletes every
     * feature_usage row for the shop. Called ONLY from
     * PaymentService::confirm() — paying removes the per-feature caps.
     */
    public static function resetUsageOnPayment(int $shopId): void
    {
        Database::execute('DELETE FROM feature_usage WHERE shop_id = :shop_id', ['shop_id' => $shopId]);
    }
}
