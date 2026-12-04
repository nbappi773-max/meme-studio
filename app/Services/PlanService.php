<?php
/**
 * Meme Studio — PlanService (M5). Plans, prices, durations and plan limits.
 *
 * PRD §10.1/10.2, §11, decisions D3/D15, FR-CFG-01/02, FR-TOOL-24.
 *
 * Rules enforced here (nothing commercial is hard-coded — §11):
 *  - Prices come ONLY from the plans table. The 1-year price is the stored
 *    price_1yr value; when it is 0/empty the service falls back to computing
 *    2 x 6-month price minus the Admin discount setting
 *    (one_year_discount_percent, D3, default 15%).
 *  - Exactly two durations exist: '6mo' (6 months) and '1yr' (12 months).
 *    There is no monthly plan.
 *  - A plan limit blocks ONLY the action that exceeds it, with an upgrade
 *    message naming the limit. It never deletes data and never blocks
 *    sign-in (§10.2). Every check returns ['allowed', 'used', 'limit',
 *    'message'] so callers (M2/M3/M4) can enforce it at the action.
 *  - Limit convention from the schema: 0 = unlimited (staff, jobs/month,
 *    customers). Storage 0 is likewise treated as unlimited.
 *  - Trial shops are measured against the Pro plan's limits (D4: the trial
 *    feature set IS the Pro set), because the trial has no paid plan row.
 *
 * D15 (finalised at M5): the M1 seed limits are KEPT unchanged — Starter
 * 1 staff / 1 GB / 200 jobs-mo / 500 customers, Pro 3 / 2 GB / 500 / 1500,
 * Business 5 / 3 GB / unlimited / unlimited. Reasons: the steps are
 * proportionate (200 jobs/mo is ~7 counter jobs a day for a one-person
 * shop; 500 is ~17 a day for a busy shop); storage stays capped even on
 * Business because storage is a real server cost, while jobs and customers
 * are cheap rows. No 005_plans_limits.sql migration is therefore needed;
 * see database/migrations/005_payment_duplicate_flag.sql for the D15 note.
 */
declare(strict_types=1);

class PlanService
{
    public const DURATIONS = ['6mo', '1yr'];

    public const DURATION_MONTHS = ['6mo' => 6, '1yr' => 12];

    /** Active plans for pricing display / checkout (live DB data — FR-CFG-01). */
    public static function allActive(): array
    {
        return (new Plan())->active();
    }

    public static function find(int $planId): ?array
    {
        return (new Plan())->find($planId);
    }

    /** Months for a duration key; throws on anything but '6mo' / '1yr'. */
    public static function durationMonths(string $duration): int
    {
        if (!isset(self::DURATION_MONTHS[$duration])) {
            throw new InvalidArgumentException('Unknown plan duration: ' . $duration);
        }
        return self::DURATION_MONTHS[$duration];
    }

    /** Localised duration label, e.g. "6 months" / "1 year". */
    public static function durationLabel(string $duration): string
    {
        return $duration === '1yr' ? t('billing.duration_1yr') : t('billing.duration_6mo');
    }

    /** Admin-set 1-year discount percent (D3, default 15). */
    public static function oneYearDiscountPercent(): int
    {
        return SettingsService::oneYearDiscountPercent();
    }

    /**
     * Price for a plan + duration, read live from the plans table.
     * 1-year: stored price_1yr when it is > 0, otherwise computed as
     * 2 x 6-month price minus the Admin discount (D3 fallback).
     */
    public static function priceFor(array $plan, string $duration): float
    {
        if ($duration === '1yr') {
            $stored = (float) ($plan['price_1yr'] ?? 0);
            if ($stored > 0) {
                return round($stored, 2);
            }
            return Plan::yearlyPriceFrom((float) $plan['price_6mo'], self::oneYearDiscountPercent());
        }
        if ($duration === '6mo') {
            return round((float) $plan['price_6mo'], 2);
        }
        throw new InvalidArgumentException('Unknown plan duration: ' . $duration);
    }

    /** Computed 1-year price (2 x 6mo minus discount) for display/comparison. */
    public static function computedYearlyPrice(array $plan): float
    {
        return Plan::yearlyPriceFrom((float) $plan['price_6mo'], self::oneYearDiscountPercent());
    }

    /** Feature switches decoded from the plan's features JSON column. */
    public static function features(array $plan): array
    {
        $decoded = json_decode((string) ($plan['features'] ?? '[]'), true);
        return is_array($decoded) ? $decoded : [];
    }

    /** True when the plan's feature switch for $key is on (absent = on). */
    public static function featureEnabled(array $plan, string $key): bool
    {
        $features = self::features($plan);
        return !array_key_exists($key, $features) || (bool) $features[$key];
    }

    /**
     * The plan that governs a shop's limits right now: its paid plan when it
     * has an active subscription, otherwise the trial plan (Pro — D4).
     * Returns null only when the plans table has no matching row at all.
     */
    public static function currentPlanForShop(int $shopId): ?array
    {
        $shop = (new Shop())->find($shopId);
        if ($shop === null) {
            return null;
        }
        if (TrialGuard::hasActiveSubscription($shop)) {
            $planId = (int) ($shop['current_plan_id'] ?? 0);
            if ($planId > 0) {
                $plan = self::find($planId);
                if ($plan !== null) {
                    return $plan;
                }
            }
            $sub = (new Subscription())->activeForShop($shopId);
            if ($sub !== null) {
                return self::find((int) $sub['plan_id']);
            }
        }
        // On trial (or no paid plan): the trial feature set is Pro (D4).
        $trialSlug = (string) Settings::get('trial_feature_set', 'pro');
        $trialPlan = (new Plan())->findBySlug($trialSlug);
        return $trialPlan ?? (new Plan())->findBySlug('pro');
    }

    /** Is $toolKey included in $plan (registry plans list)? FR-TOOL-24. */
    public static function toolAllowed(array $plan, string $toolKey): bool
    {
        $tool = ToolsRegistry::findByKey($toolKey);
        if ($tool === null || (int) $tool['published'] !== 1) {
            return false;
        }
        return in_array((int) $plan['id'], ToolsRegistry::plansFor($tool), true);
    }

    // ------------------------------------------------------------ limits ----

    /** Accounts in the shop (owner + staff) against max_staff. 0 = unlimited. */
    public static function checkStaff(int $shopId, ?array $plan = null): array
    {
        $plan ??= self::currentPlanForShop($shopId);
        $limit = $plan !== null ? (int) $plan['max_staff'] : 1;
        $used = (int) (Database::fetchOne(
            'SELECT COUNT(*) AS c FROM users WHERE shop_id = :shop_id',
            ['shop_id' => $shopId]
        )['c'] ?? 0);
        return self::limitResult($used, $limit, 'billing.limit_staff', [
            'used' => $used, 'limit' => $limit,
            'plan' => $plan !== null ? (new Plan())->displayName($plan) : '',
        ]);
    }

    /**
     * Storage against max_storage_gb. $additionalBytes is the upload being
     * attempted (0 = just report usage). 0 GB limit = unlimited.
     */
    public static function checkStorage(int $shopId, int $additionalBytes = 0, ?array $plan = null): array
    {
        $plan ??= self::currentPlanForShop($shopId);
        $limitGb = $plan !== null ? (float) $plan['max_storage_gb'] : 1.0;
        $shop = (new Shop())->find($shopId);
        $used = $shop !== null ? (int) $shop['storage_used_bytes'] : 0;
        $limitBytes = $limitGb <= 0 ? 0 : (int) round($limitGb * 1024 * 1024 * 1024);
        $result = self::limitResult($used + $additionalBytes, $limitBytes, 'billing.limit_storage', [
            'used' => $used, 'limit' => $limitBytes,
            'plan' => $plan !== null ? (new Plan())->displayName($plan) : '',
        ]);
        $result['used_bytes'] = $used;
        $result['limit_bytes'] = $limitBytes;
        $result['percent'] = $limitBytes > 0 ? round($used / $limitBytes * 100, 1) : 0.0;
        $result['warn_90'] = $limitBytes > 0 && $result['percent'] >= 90.0;
        return $result;
    }

    /**
     * Jobs created in the current calendar month against max_jobs_per_month.
     * Cancelled jobs do not consume the quota (they produced no counter work
     * that counts against the month). 0 = unlimited.
     */
    public static function checkJobsThisMonth(int $shopId, ?array $plan = null): array
    {
        $plan ??= self::currentPlanForShop($shopId);
        $limit = $plan !== null ? (int) $plan['max_jobs_per_month'] : 200;
        $used = (int) (Database::fetchOne(
            "SELECT COUNT(*) AS c FROM jobs
             WHERE shop_id = :shop_id AND status <> 'cancelled'
               AND YEAR(created_at) = YEAR(NOW()) AND MONTH(created_at) = MONTH(NOW())",
            ['shop_id' => $shopId]
        )['c'] ?? 0);
        return self::limitResult($used, $limit, 'billing.limit_jobs', [
            'used' => $used, 'limit' => $limit,
            'plan' => $plan !== null ? (new Plan())->displayName($plan) : '',
        ]);
    }

    /** Customers in the shop against max_customers. 0 = unlimited. */
    public static function checkCustomers(int $shopId, ?array $plan = null): array
    {
        $plan ??= self::currentPlanForShop($shopId);
        $limit = $plan !== null ? (int) $plan['max_customers'] : 500;
        $used = (int) (Database::fetchOne(
            'SELECT COUNT(*) AS c FROM customers WHERE shop_id = :shop_id',
            ['shop_id' => $shopId]
        )['c'] ?? 0);
        return self::limitResult($used, $limit, 'billing.limit_customers', [
            'used' => $used, 'limit' => $limit,
            'plan' => $plan !== null ? (new Plan())->displayName($plan) : '',
        ]);
    }

    /**
     * One-call limit check for an action. $action: staff|storage|jobs|customers.
     * $extra: bytes for storage. Returns the same ['allowed', ...] shape.
     */
    public static function check(int $shopId, string $action, int $extra = 0): array
    {
        return match ($action) {
            'staff' => self::checkStaff($shopId),
            'storage' => self::checkStorage($shopId, $extra),
            'jobs' => self::checkJobsThisMonth($shopId),
            'customers' => self::checkCustomers($shopId),
            default => throw new InvalidArgumentException('Unknown limit action: ' . $action),
        };
    }

    /**
     * Shared limit verdict. $limit 0 = unlimited (never blocks). When the
     * limit is hit the message names the limit and the plan (§10.2) — the
     * caller shows it and blocks ONLY that action.
     */
    private static function limitResult(int $used, int $limit, string $messageKey, array $vars): array
    {
        // The caller asks BEFORE creating, so used >= limit blocks. For
        // storage the caller passes used+additional bytes, so reaching the
        // limit exactly also blocks (a full disk must not accept bytes).
        $allowed = $limit === 0 || $used < $limit;
        return [
            'allowed' => $allowed,
            'used' => $used,
            'limit' => $limit,
            'unlimited' => $limit === 0,
            'message' => $allowed ? '' : t($messageKey, $vars),
        ];
    }
}
