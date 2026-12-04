<?php
/**
 * Meme Studio — BillingController (M5). Subscription + plans screens
 * (PRD §10, FR-PAY-04, FR-SHOP-03/04).
 *
 * MERGE NOTE (task-allowed): there is no separate SubscriptionController.php.
 * Subscription state is a read of the subscriptions table (Subscription
 * model) and the write path is PaymentService::confirm(); a second
 * controller would only duplicate BillingController's index/history, so
 * subscription display lives here (index + history) and the lifecycle
 * lives in TrialService / PaymentService.
 *
 * All routes are allow_locked: a locked shop MUST be able to reach the
 * billing screens to pay (the Router otherwise redirects locked shops to
 * the locked screen). Staff have no 'shop.billing' permission (seed §6.2),
 * so the Router returns 403 for staff — billing is owner-only.
 */
declare(strict_types=1);

class BillingController
{
    private function shop(): array
    {
        $shop = TrialGuard::shopForUser(Auth::user());
        if ($shop === null) {
            flash('error', t('error.generic'));
            redirect('profile');
        }
        return $shop;
    }

    /** Subscription overview: status, current plan, history, pending payments. */
    public function index(): void
    {
        $shop = $this->shop();
        $shopId = (int) $shop['id'];
        // Last-2-days trial reminder: safe to trigger here (once-a-day guard).
        TrialService::sendTrialReminder($shopId);
        TrialService::transitionToLocked($shopId);
        View::render('shop/billing/index', [
            'title' => t('billing.title'),
            'shop' => $shop,
            'status' => TrialService::status($shopId),
            'plans' => PlanService::allActive(),
            'subscriptions' => (new Subscription())->forShop($shopId, 10),
            'payments' => PaymentService::forShop($shopId, 10),
            'trial_limit' => FeatureUsage::trialLimit(),
            'usage' => FeatureUsage::remainingForAll($shopId),
        ], 'shop');
    }

    /** Plan list with live prices, both durations (FR-CFG-01). */
    public function plans(): void
    {
        $shop = $this->shop();
        $shopId = (int) $shop['id'];
        $plans = PlanService::allActive();
        $priced = [];
        foreach ($plans as $plan) {
            $plan['price_6mo_value'] = PlanService::priceFor($plan, '6mo');
            $plan['price_1yr_value'] = PlanService::priceFor($plan, '1yr');
            $plan['price_1yr_computed'] = PlanService::computedYearlyPrice($plan);
            $plan['discount_percent_value'] = PlanService::oneYearDiscountPercent();
            $priced[] = $plan;
        }
        View::render('shop/billing/plans', [
            'title' => t('billing.plans_title'),
            'shop' => $shop,
            'status' => TrialService::status($shopId),
            'plans' => $priced,
            'trial_limit' => FeatureUsage::trialLimit(),
        ], 'shop');
    }

    /** Confirm-plan step: plan + duration summary before payment (FR-PAY-02). */
    public function subscribe(): void
    {
        $shop = $this->shop();
        $planId = (int) ($_GET['plan'] ?? 0);
        $duration = (string) ($_GET['duration'] ?? '6mo');
        $plan = $planId > 0 ? PlanService::find($planId) : null;
        if ($plan === null || (int) $plan['is_active'] !== 1 || !in_array($duration, PlanService::DURATIONS, true)) {
            flash('error', t('billing.plan_not_available'));
            redirect('shop/billing/plans');
        }
        View::render('shop/billing/subscribe', [
            'title' => t('billing.subscribe_title'),
            'shop' => $shop,
            'status' => TrialService::status((int) $shop['id']),
            'plan' => $plan,
            'duration' => $duration,
            'amount' => PlanService::priceFor($plan, $duration),
            'methods' => PaymentService::enabledMethods(),
        ], 'shop');
    }

    /** Subscription + payment history with receipts (FR-PAY-04). */
    public function history(): void
    {
        $shop = $this->shop();
        $shopId = (int) $shop['id'];
        View::render('shop/billing/history', [
            'title' => t('billing.history_title'),
            'shop' => $shop,
            'status' => TrialService::status($shopId),
            'subscriptions' => (new Subscription())->forShop($shopId, 50),
            'payments' => PaymentService::forShop($shopId, 50),
        ], 'shop');
    }

    /**
     * Full paywall for a locked shop (FR-SHOP-04, §10.3): why it is locked,
     * what stays visible, and the plans + pay path.
     * NOTE: M1's auth/locked.php is M1-owned and still says payment "arrives
     * in M5" with a link to the profile page. This screen is the real M5
     * paywall; the one-line update to auth/locked.php (link to
     * shop/billing/plans) is a CORE-GAP for the M1 owner / integration pass
     * — M5 may not edit M1 files. Locked shops reach this screen from the
     * billing menu and from BillingController::index().
     */
    public function locked(): void
    {
        $shop = $this->shop();
        $shopId = (int) $shop['id'];
        TrialService::transitionToLocked($shopId);
        View::render('shop/billing/locked', [
            'title' => t('trial.locked_title'),
            'shop' => $shop,
            'status' => TrialService::status($shopId),
            'reason' => TrialGuard::lockReason($shop),
            'plans' => PlanService::allActive(),
        ], 'shop');
    }
}
