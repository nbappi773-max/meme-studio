<?php
/**
 * Meme Studio — ShopSettingsController (M2). Shop-level settings
 * (PRD §7.7): the Owner edits shop name, logo and address here.
 * (Per-user account/language/theme stay on the Profile page, M1.)
 * Route permission shop.settings; logo upload goes through
 * FileStorageService (image only, random name under
 * storage/uploads/<shop_id>/logo/ — not a customer file, not counted
 * in storage). Writes call TrialGuard::requireNotLocked().
 */
declare(strict_types=1);

class ShopSettingsController
{
    public function show(): void
    {
        $shop = TrialGuard::shopForUser();
        if ($shop === null) {
            redirect('profile');
        }
        View::render('shop/settings', [
            'title' => t('settings.shop_title'),
            'shop' => $shop,
            'errors' => [],
            'is_locked' => TrialGuard::isLocked(),
        ], 'shop');
    }

    public function update(): void
    {
        TrialGuard::requireNotLocked();
        if (!verify_csrf($_POST['_csrf'] ?? null)) {
            flash('error', t('error.csrf'));
            redirect('shop/settings');
        }
        $user = Auth::user();
        $shop = TrialGuard::shopForUser($user);
        if ($shop === null) {
            redirect('profile');
        }
        $name = trim((string) ($_POST['name'] ?? ''));
        $address = trim((string) ($_POST['address'] ?? '')) ?: null;
        $phone = trim((string) ($_POST['phone'] ?? '')) ?: null;
        $errors = [];
        if ($name === '') {
            $errors['name'] = t('form.required');
        }
        if ($phone !== null && !preg_match('/^01[3-9]\d{8}$/', $phone)) {
            $errors['phone'] = t('form.invalid_mobile');
        }
        $logoPath = $shop['logo_path'] ?? null;
        if (!empty($_FILES['logo']) && ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $errorKey = null;
            $stored = FileStorageService::storeLogo((int) $shop['id'], $_FILES['logo'], $errorKey);
            if ($stored === null) {
                $errors['logo'] = t($errorKey ?? 'file.upload_failed');
            } else {
                $logoPath = $stored;
            }
        }
        if ($errors !== []) {
            keep_old_input(['name' => $name, 'address' => $address, 'phone' => $phone]);
            View::render('shop/settings', [
                'title' => t('settings.shop_title'),
                'shop' => $shop,
                'errors' => $errors,
                'is_locked' => false,
            ], 'shop');
        }
        $oldLogo = $shop['logo_path'] ?? null;
        (new Shop())->update((int) $shop['id'], [
            'name' => $name,
            'address' => $address,
            'phone' => $phone,
            'logo_path' => $logoPath,
        ]);
        if ($logoPath !== $oldLogo && $oldLogo !== null && $oldLogo !== '') {
            $oldFull = FileStorageService::absolutePath((int) $shop['id'], (string) $oldLogo);
            if ($oldFull !== '' && is_file($oldFull)) {
                @unlink($oldFull);
            }
        }
        Activity::log((int) $user['id'], 'shop.settings', 'shop', (int) $shop['id'], $name);
        clear_old_input();
        flash('success', t('settings.saved'));
        redirect('shop/settings');
    }
}
