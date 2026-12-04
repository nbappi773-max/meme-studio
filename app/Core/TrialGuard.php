<?php
/**
 * Meme Studio — TrialGuard (M1). Locked-state enforcement (PRD §10.3, §7.1
 * FR-SHOP-04). A shop is LOCKED when its trial has expired AND it has no
 * active paid subscription. Locked shops: sign-in still works, existing
 * data is visible read-only, but create/edit/upload/tool-use/download are
 * blocked and a payment screen is shown (M5 builds the payment screen;
 * M1 provides the guard + the locked view).
 */
declare(strict_types=1);

class TrialGuard
{
    /** Shop row for a user (null for Super Admin / no shop). */
    public static function shopForUser(?array $user = null): ?array
    {
        $user ??= Auth::user();
        if ($user === null || empty($user['shop_id'])) {
            return null;
        }
        return (new Shop())->find((int) $user['shop_id']);
    }

    /** True when the shop has an active paid subscription right now. */
    public static function hasActiveSubscription(?array $shop = null): bool
    {
        $shop ??= self::shopForUser();
        if ($shop === null) {
            return false;
        }
        $row = Database::fetchOne(
            "SELECT id FROM subscriptions
             WHERE shop_id = :shop_id AND status = 'active' AND expires_at > NOW()
             ORDER BY expires_at DESC LIMIT 1",
            ['shop_id' => $shop['id']]
        );
        return $row !== null;
    }

    /** True while the trial window is still open. */
    public static function isOnTrial(?array $shop = null): bool
    {
        $shop ??= self::shopForUser();
        if ($shop === null || empty($shop['trial_ends_at'])) {
            return false;
        }
        return strtotime($shop['trial_ends_at']) > time() && !self::hasActiveSubscription($shop);
    }

    /** Days (whole, rounded up) remaining on trial or subscription, 0 when over. */
    public static function daysRemaining(?array $shop = null): int
    {
        $shop ??= self::shopForUser();
        if ($shop === null) {
            return 0;
        }
        if (self::hasActiveSubscription($shop)) {
            $row = Database::fetchOne(
                "SELECT expires_at FROM subscriptions
                 WHERE shop_id = :shop_id AND status = 'active' AND expires_at > NOW()
                 ORDER BY expires_at DESC LIMIT 1",
                ['shop_id' => $shop['id']]
            );
            $ends = $row['expires_at'] ?? null;
        } else {
            $ends = $shop['trial_ends_at'] ?? null;
        }
        if ($ends === null) {
            return 0;
        }
        return max(0, (int) ceil((strtotime($ends) - time()) / 86400));
    }

    /** The lock predicate used by the Router and controllers. */
    public static function isLocked(?array $user = null): bool
    {
        $user ??= Auth::user();
        if ($user === null) {
            return false;
        }
        if (($user['role_name'] ?? '') === 'super_admin') {
            return false; // Admin panel is never trial-locked.
        }
        $shop = self::shopForUser($user);
        if ($shop === null) {
            return false;
        }
        if (in_array($shop['status'], ['suspended', 'banned'], true)) {
            return true; // Suspended/banned shops are also locked out of writes.
        }
        if (self::hasActiveSubscription($shop)) {
            return false;
        }
        return !self::isOnTrial($shop);
    }

    /** Human-readable lock reason for the locked screen. */
    public static function lockReason(?array $shop = null): string
    {
        $shop ??= self::shopForUser();
        if ($shop === null) {
            return t('trial.locked_message');
        }
        if (in_array($shop['status'], ['suspended', 'banned'], true)) {
            return t('trial.locked_suspended');
        }
        return t('trial.locked_expired');
    }

    /**
     * Block a write action for a locked shop. Call at the top of every
     * create/edit/upload/tool-use/download handler (M2–M5 use this).
     */
    public static function requireNotLocked(?array $user = null): void
    {
        if (self::isLocked($user)) {
            flash('warning', self::lockReason());
            redirect('locked');
        }
    }
}
