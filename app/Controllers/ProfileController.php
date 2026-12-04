<?php
/**
 * Meme Studio — ProfileController (M1). Per-user Profile / Settings page
 * (PRD §7.7, FR-PROFILE-01–04): account edit, password change, language,
 * theme System/Light/Dark — applies instantly, saved to
 * users.theme_preference + localStorage (theme.js). Shop-level settings
 * stay in Shop Settings (M2); Admin global settings stay in §11 (M6).
 */
declare(strict_types=1);

class ProfileController
{
    private function layoutFor(?array $user): string
    {
        return $user !== null && Auth::isSuperAdmin($user) ? 'admin' : 'shop';
    }

    public function show(): void
    {
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        View::render('profile/settings', [
            'title' => t('profile.title'),
            'shop' => $shop,
            'days_remaining' => $shop !== null ? TrialGuard::daysRemaining($shop) : 0,
            'is_trial' => $shop !== null && TrialGuard::isOnTrial($shop),
            'is_locked' => TrialGuard::isLocked($user),
        ], $this->layoutFor($user));
    }

    public function update(): void
    {
        $user = Auth::user();
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('profile');
        }
        $name = trim($_POST['name'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $errors = [];
        if ($name === '') {
            $errors['name'] = t('form.required');
        }
        if (!preg_match('/^01[3-9]\d{8}$/', $mobile)) {
            $errors['mobile'] = t('form.invalid_mobile');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = t('form.invalid_email');
        }
        $userModel = new User();
        if ($email !== $user['email'] && $userModel->emailExists($email, (int) $user['id'])) {
            $errors['email'] = t('auth.email_taken');
        }
        if ($errors !== []) {
            keep_old_input(['name' => $name, 'mobile' => $mobile, 'email' => $email]);
            $this->show();
        }
        $userModel->update((int) $user['id'], ['name' => $name, 'mobile' => $mobile, 'email' => $email]);
        clear_old_input();
        Activity::log((int) $user['id'], 'profile.update', 'user', (int) $user['id'], null);
        flash('success', t('profile.saved'));
        redirect('profile');
    }

    public function changePassword(): void
    {
        $user = Auth::user();
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('profile');
        }
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['new_password_confirm'] ?? '');
        if (!password_verify($current, $user['password_hash'])) {
            flash('error', t('auth.password_wrong'));
            redirect('profile');
        }
        if (strlen($new) < 8 || $new !== $confirm) {
            flash('error', strlen($new) < 8 ? t('form.password_min') : t('form.password_mismatch'));
            redirect('profile');
        }
        (new User())->changePassword((int) $user['id'], $new);
        Activity::log((int) $user['id'], 'auth.password_change', 'user', (int) $user['id'], null);
        flash('success', t('auth.password_changed'));
        redirect('profile');
    }

    /** Language switch (header + profile). POST, CSRF-checked, saves to users.language. */
    public function setLanguage(): void
    {
        $user = Auth::user();
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('profile');
        }
        $language = in_array($_POST['language'] ?? '', ['bn', 'en'], true) ? $_POST['language'] : 'bn';
        (new User())->update((int) $user['id'], ['language' => $language]);
        $_SESSION['locale'] = $language;
        flash('success', t('profile.language_saved'));
        redirect($_POST['redirect'] ?? 'profile');
    }

    /**
     * Theme save (AJAX from theme.js, FR-PROFILE-01/02). Applies instantly
     * client-side; this endpoint persists it to users.theme_preference.
     * Returns JSON {ok:true, theme:"dark"}. Also accepts a normal POST.
     */
    public function setTheme(): void
    {
        $user = Auth::user();
        $theme = in_array($_POST['theme'] ?? '', ['system', 'light', 'dark'], true) ? $_POST['theme'] : 'system';
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            header('Content-Type: application/json');
            echo json_encode(['ok' => false, 'error' => t('error.csrf')]);
            exit;
        }
        (new User())->update((int) $user['id'], ['theme_preference' => $theme]);
        $_SESSION['theme_preference'] = $theme;
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => true, 'theme' => $theme]);
            exit;
        }
        flash('success', t('profile.theme_saved'));
        redirect('profile');
    }
}
