<?php
/**
 * Meme Studio — Shop DashboardController (M2). FR-SHOP-03 (PRD §7.1):
 * today's jobs, pending jobs, ready-for-delivery jobs, today's income,
 * trial/subscription days remaining, trial uses remaining per feature
 * (out of 15, via FeatureUsage), storage usage vs plan limit with a 90%
 * warning. Read-only: allowed while the shop is locked (allow_locked route).
 * Quick customer search box (FR-CUST-06) posts to the customer list.
 */
declare(strict_types=1);

class DashboardController
{
    public function index(): void
    {
        $user = Auth::user();
        $shopId = (int) ($user['shop_id'] ?? 0);
        $shop = TrialGuard::shopForUser($user);
        $stats = (new Job())->dashboardStats($shopId);
        $storage = FileStorageService::storageSummary($shopId);
        $isTrial = $shop !== null && TrialGuard::isOnTrial($shop);
        $isLocked = TrialGuard::isLocked($user);
        $usesRemaining = FeatureUsage::remainingForAll($shopId);
        $trialLimit = FeatureUsage::trialLimit();
        $tools = ToolsRegistry::all();
        $announcements = Database::fetchAll(
            "SELECT * FROM announcements WHERE is_active = 1
             AND (starts_at IS NULL OR starts_at <= NOW())
             AND (ends_at IS NULL OR ends_at >= NOW())
             ORDER BY created_at DESC, id DESC LIMIT 5"
        );
        $notices = Notifier::unreadForShop($shopId, 5);
        $recentJobs = (new Job())->recentForShop($shopId, 8);
        View::render('shop/dashboard', [
            'title' => t('dashboard.title'),
            'shop' => $shop,
            'stats' => $stats,
            'storage' => $storage,
            'storage_warning' => $storage['percent'] >= 90,
            'storage_full' => $storage['limit'] > 0 && $storage['used'] >= $storage['limit'],
            'days_remaining' => $shop !== null ? TrialGuard::daysRemaining($shop) : 0,
            'is_trial' => $isTrial,
            'is_locked' => $isLocked,
            'is_paid' => $shop !== null && TrialGuard::hasActiveSubscription($shop),
            'uses_remaining' => $usesRemaining,
            'trial_limit' => $trialLimit,
            'tools' => $tools,
            'announcements' => $announcements,
            'notices' => $notices,
            'recent_jobs' => $recentJobs,
        ], 'shop');
    }
}
