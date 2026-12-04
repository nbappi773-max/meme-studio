<?php
/**
 * Meme Studio — Admin SettingController (M6, FR-ADMIN-05, §11, FR-MAIL-01).
 * Global settings, one tab per group: general, payments, email, trial,
 * tools, content. Every commercial value lives in the DB (never hard-coded
 * in code). The SMTP password is NEVER a setting, NEVER shown in the form
 * and NEVER stored in the DB — it lives only in .env (MAIL_PASSWORD); the
 * email tab shows only whether a password is configured in the environment.
 * Payment methods are managed on their own screen (PaymentMethodController),
 * not as settings — the payments tab holds only the discount / renewal rule.
 */
declare(strict_types=1);

class SettingController
{
    private function admin(): array
    {
        return Auth::user();
    }

    public function index(): void
    {
        $tab = $_GET['tab'] ?? 'general';
        $tabs = array_keys(AdminService::editableSettings());
        if (!in_array($tab, $tabs, true)) {
            $tab = 'general';
        }
        View::render('admin/settings', [
            'title' => t('admin.settings'),
            'tab' => $tab,
            'tabs' => $tabs,
            'settings' => Settings::all(),
            'smtp_password_configured' => (string) config('mail.password', '') !== '',
            'payment_methods' => AdminService::paymentMethods(),
        ], 'admin');
    }

    public function save(): void
    {
        $group = $_POST['group'] ?? 'general';
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('admin/settings', ['tab' => $group]);
        }
        $allowed = AdminService::editableSettings()[$group] ?? null;
        if ($allowed === null) {
            flash('error', t('error.not_found'));
            redirect('admin/settings');
        }
        // Unchecked checkboxes are absent from POST — treat them as off.
        $input = $_POST;
        foreach (['maintenance_mode', 'renew_early_from_current_expiry'] as $flag) {
            if (in_array($flag, $allowed, true) && !array_key_exists($flag, $input)) {
                $input[$flag] = '0';
            }
        }
        AdminService::saveSettingsGroup($group, $input, (int) $this->admin()['id']);
        flash('success', t('admin.settings_saved'));
        redirect('admin/settings', ['tab' => $group]);
    }
}
