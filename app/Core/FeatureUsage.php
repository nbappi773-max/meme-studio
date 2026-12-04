<?php
/**
 * Meme Studio — FeatureUsage (M1). Trial per-feature counters (PRD §10.3,
 * FR-TOOL-22). ONE use = ONE completed output (export / print-ready file /
 * one completed bulk ZIP). Previews, opening a tool, cropping and correcting
 * do NOT count. Call record() ONLY at the moment an output is produced.
 */
declare(strict_types=1);

class FeatureUsage
{
    /** Trial cap for one feature (Admin setting, default 15 — D4). */
    public static function trialLimit(): int
    {
        return max(0, Settings::getInt('trial_uses_per_feature', 15));
    }

    /** Uses recorded for this shop + tool key (current trial/period). */
    public static function count(int $shopId, string $toolKey): int
    {
        $row = Database::fetchOne(
            'SELECT uses FROM feature_usage WHERE shop_id = :shop_id AND tool_key = :tool_key',
            ['shop_id' => $shopId, 'tool_key' => $toolKey]
        );
        return $row === null ? 0 : (int) $row['uses'];
    }

    /** Uses remaining for this feature during the trial. Paid shops: unlimited. */
    public static function remaining(int $shopId, string $toolKey): int
    {
        $shop = (new Shop())->find($shopId);
        if ($shop !== null && TrialGuard::hasActiveSubscription($shop)) {
            return PHP_INT_MAX; // Paid: per-feature caps are removed (§10.3).
        }
        return max(0, self::trialLimit() - self::count($shopId, $toolKey));
    }

    /** True when this feature has hit its trial cap for this shop. */
    public static function isExhausted(int $shopId, string $toolKey): bool
    {
        $shop = (new Shop())->find($shopId);
        if ($shop !== null && TrialGuard::hasActiveSubscription($shop)) {
            return false;
        }
        return self::count($shopId, $toolKey) >= self::trialLimit();
    }

    /**
     * Record ONE completed output. Returns false when the trial cap for this
     * feature is already reached (caller must show the upgrade message and
     * must NOT produce the output). Never call on preview.
     */
    public static function record(int $shopId, string $toolKey, ?int $userId = null, ?int $customerId = null): bool
    {
        if (self::isExhausted($shopId, $toolKey)) {
            return false;
        }
        Database::execute(
            'INSERT INTO feature_usage (shop_id, tool_key, uses, last_used_at)
             VALUES (:shop_id, :tool_key, 1, NOW())
             ON DUPLICATE KEY UPDATE uses = uses + 1, last_used_at = NOW()',
            ['shop_id' => $shopId, 'tool_key' => $toolKey]
        );
        return true;
    }

    /** Remaining uses for every tool, for the dashboard (FR-SHOP-03). */
    public static function remainingForAll(int $shopId): array
    {
        $out = [];
        foreach (ToolsRegistry::allKeys() as $key) {
            $out[$key] = self::remaining($shopId, $key);
        }
        return $out;
    }
}
