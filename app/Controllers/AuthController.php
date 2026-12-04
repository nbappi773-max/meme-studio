<?php
/**
 * Meme Studio — AuthController (M1). Register (instant activation, trial
 * starts, welcome email — FR-SHOP-01), login email-or-mobile + remember-me,
 * logout, forgot/reset (FR-SHOP-02). Forms keep entered data on error
 * (FR-UX-04) and show errors in the user's language next to the field.
 */
declare(strict_types=1);

class AuthController
{
    public function showRegister(): void
    {
        View::render('auth/register', ['title' => t('auth.register_title')], 'public');
    }

    public function register(): void
    {
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('register');
        }
        $input = [
            'shop_name' => trim($_POST['shop_name'] ?? ''),
            'owner_name' => trim($_POST['owner_name'] ?? ''),
            'mobile' => trim($_POST['mobile'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
        ];
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');
        $errors = $this->validateRegister($input, $password, $passwordConfirm);
        if ($errors !== []) {
            keep_old_input($input);
            View::render('auth/register', ['title' => t('auth.register_title'), 'errors' => $errors], 'public');
        }

        $userModel = new User();
        if ($userModel->emailExists($input['email'])) {
            keep_old_input($input);
            View::render('auth/register', ['title' => t('auth.register_title'), 'errors' => ['email' => t('auth.email_taken')]], 'public');
        }

        $trialDays = SettingsService::trialDays();
        try {
            Database::beginTransaction();
            $ownerRoleId = $userModel->roleIdByName('shop_owner');
            $userId = $userModel->create([
                'shop_id' => null,
                'role_id' => $ownerRoleId,
                'name' => $input['owner_name'],
                'mobile' => $input['mobile'],
                'email' => $input['email'],
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'status' => 'active',
                'theme_preference' => 'system',
                'language' => 'bn',
            ]);
            $shopId = (new Shop())->create([
                'owner_user_id' => $userId,
                'name' => $input['shop_name'],
                'phone' => $input['mobile'],
                'status' => 'active',
                'trial_ends_at' => date('Y-m-d H:i:s', time() + $trialDays * 86400),
            ]);
            $userModel->update($userId, ['shop_id' => $shopId]);
            Database::commit();
        } catch (Throwable $e) {
            Database::rollBack();
            error_log('Meme Studio register failed: ' . $e->getMessage());
            flash('error', t('auth.register_failed'));
            redirect('register');
        }

        $user = $userModel->find($userId);
        Activity::log($userId, 'auth.register', 'shop', $shopId, $input['shop_name']);
        Auth::login($user, false);
        // Welcome email (FR-SHOP-01 / FR-MAIL-02). Failure must not block signup;
        // MailService logs to mail_logs and the notice below still appears.
        MailService::sendWithNotice(
            $shopId,
            $input['email'],
            'welcome',
            ['name' => $input['owner_name'], 'shop' => $input['shop_name'], 'days' => (string) $trialDays, 'url' => url('login')],
            'trial',
            t('trial.days_remaining', ['days' => $trialDays]),
            t('auth.register_success')
        );
        clear_old_input();
        flash('success', t('auth.register_success'));
        // M7: a new shop goes straight to its dashboard (FR-SHOP-02/D10),
        // not to Profile — the trial banner + days remaining are on the
        // dashboard. Was redirect('profile') (M1, before M2's dashboard).
        redirect(Auth::homeRoute());
    }

    private function validateRegister(array $input, string $password, string $passwordConfirm): array
    {
        $errors = [];
        if ($input['shop_name'] === '') {
            $errors['shop_name'] = t('form.required');
        }
        if ($input['owner_name'] === '') {
            $errors['owner_name'] = t('form.required');
        }
        if (!preg_match('/^01[3-9]\d{8}$/', $input['mobile'])) {
            $errors['mobile'] = t('form.invalid_mobile');
        }
        if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = t('form.invalid_email');
        }
        if (strlen($password) < 8) {
            $errors['password'] = t('form.password_min');
        }
        if ($password !== $passwordConfirm) {
            $errors['password_confirm'] = t('form.password_mismatch');
        }
        return $errors;
    }

    public function showLogin(): void
    {
        View::render('auth/login', ['title' => t('auth.login_title')], 'public');
    }

    public function login(): void
    {
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('login');
        }
        $identifier = trim($_POST['identifier'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $remember = !empty($_POST['remember_me']);
        $user = Auth::attempt($identifier, $password, $remember);
        if ($user === null) {
            // Same message for wrong credentials and blocked accounts: do not
            // reveal whether the account exists or is banned (no enumeration).
            keep_old_input(['identifier' => $identifier]);
            View::render('auth/login', ['title' => t('auth.login_title'), 'errors' => ['identifier' => t('auth.login_failed')]], 'public');
        }
        clear_old_input();
        redirect(Auth::homeRoute());
    }

    public function logout(): void
    {
        // M7: logout is a state-changing POST, so it verifies CSRF like
        // every other POST handler. All logout forms already send
        // csrf_field(), so no view change is needed.
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect(Auth::homeRoute());
        }
        Auth::logout();
        flash('success', t('auth.logout_success'));
        redirect('login');
    }

    public function showForgot(): void
    {
        View::render('auth/forgot', ['title' => t('auth.forgot_title')], 'public');
    }

    public function forgot(): void
    {
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('forgot-password');
        }
        $email = trim($_POST['email'] ?? '');
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $token = Auth::createPasswordReset($email);
            if ($token !== null) {
                MailService::send($email, 'password_reset', ['reset_url' => url('reset-password', ['token' => $token])]);
            }
        }
        // Same message whether or not the account exists (no enumeration).
        flash('success', t('auth.forgot_sent'));
        redirect('login');
    }

    public function showReset(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        if (Auth::validatePasswordReset($token) === null) {
            flash('error', t('auth.reset_invalid'));
            redirect('forgot-password');
        }
        View::render('auth/reset', ['title' => t('auth.reset_title'), 'token' => $token], 'public');
    }

    public function reset(): void
    {
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('login');
        }
        $token = (string) ($_POST['token'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');
        if (strlen($password) < 8 || $password !== $passwordConfirm) {
            View::render('auth/reset', [
                'title' => t('auth.reset_title'),
                'token' => $token,
                'errors' => ['password' => strlen($password) < 8 ? t('form.password_min') : t('form.password_mismatch')],
            ], 'public');
        }
        if (!Auth::resetPassword($token, $password)) {
            flash('error', t('auth.reset_invalid'));
            redirect('forgot-password');
        }
        flash('success', t('auth.reset_success'));
        redirect('login');
    }

    /** Locked / paywall screen (M1 shell; M5 builds the payment flow). */
    public function locked(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        View::render('auth/locked', [
            'title' => t('trial.locked_title'),
            'reason' => TrialGuard::lockReason($shop),
            'days_remaining' => 0,
        ], $user !== null && Auth::isSuperAdmin($user) ? 'admin' : 'shop');
    }
}
