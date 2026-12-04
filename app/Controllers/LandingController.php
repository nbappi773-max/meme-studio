<?php
/**
 * Meme Studio — LandingController (M7, PRD §21 M7, D10, FR-SHOP-02,
 * FR-CFG-01). The ONE public landing page for visitors.
 *
 * - Signed-in users NEVER see it: the routes are ['guest' => true] (the
 *   Router redirects them to Auth::homeRoute()) and public/index.php
 *   already redirects a signed-in user on '' to the same home route.
 * - Pricing is LIVE from the plans table (Plan::active()) — never
 *   hard-coded. An Admin price change appears here and on the in-app
 *   upgrade screen at the same time (FR-CFG-01). The 1-year price shown
 *   is the stored price_1yr value, not recomputed here.
 * - Headline / subheadline come from Admin settings (content group,
 *   FR-ADMIN-05); the trial length / uses come from settings too.
 * - Bangla-first copy with an English switch: the switcher posts to the
 *   guest 'language' route below (session-only for visitors; signed-in
 *   users keep using profile/language, which also saves to their account).
 */
declare(strict_types=1);

class LandingController
{
    /** GET / — the landing page (guests only). */
    public function index(): void
    {
        View::render('landing/index', $this->pageData(), 'landing');
    }

    /** GET /pricing — pricing section as its own page (guests only). */
    public function pricing(): void
    {
        View::render('landing/pricing', $this->pageData(), 'landing');
    }

    /** GET /signup-cta — every trial-signup CTA points here. */
    public function signupCta(): void
    {
        if (Auth::check()) {
            redirect(Auth::homeRoute());
        }
        redirect('register');
    }

    /** POST /language — guest language switch (session only, no account). */
    public function setLanguage(): void
    {
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('');
        }
        $language = in_array($_POST['language'] ?? '', ['bn', 'en'], true) ? $_POST['language'] : 'bn';
        $_SESSION['locale'] = $language;
        $back = (string) ($_POST['redirect'] ?? '');
        // Only same-site landing/auth destinations — never an open redirect.
        $allowed = ['', 'pricing', 'login', 'register', 'forgot-password'];
        redirect(in_array($back, $allowed, true) ? $back : '');
    }

    /** Data shared by index + pricing: live plans, trial rules, content. */
    private function pageData(): array
    {
        $locale = current_locale();
        $headlineKey = $locale === 'bn' ? 'landing_headline_bn' : 'landing_headline_en';
        $subKey = $locale === 'bn' ? 'landing_subheadline_bn' : 'landing_subheadline_en';
        $headline = (string) Settings::get($headlineKey, '');
        if ($headline === '') {
            $headline = (string) Settings::get($locale === 'bn' ? 'landing_headline_en' : 'landing_headline_bn', '');
        }
        if ($headline === '') {
            $headline = t('app.tagline');
        }
        $subheadline = (string) Settings::get($subKey, '');
        $plans = (new Plan())->active();
        foreach ($plans as &$plan) {
            $plan['display_name'] = (new Plan())->displayName($plan);
            $plan['features'] = json_decode((string) ($plan['features'] ?? '{}'), true) ?: [];
            $plan['discount'] = (int) ($plan['discount_percent'] ?? 0);
        }
        unset($plan);
        return [
            'title' => t('app.name'),
            'plans' => $plans,
            'headline' => $headline,
            'subheadline' => $subheadline,
            'trial_days' => Settings::getInt('trial_days', 7),
            'trial_uses' => FeatureUsage::trialLimit(),
            'support_whatsapp' => (string) Settings::get('support_whatsapp', ''),
            'support_email' => (string) Settings::get('support_email', ''),
            'site_name' => (string) Settings::get('site_name', 'Meme Studio'),
        ];
    }
}
