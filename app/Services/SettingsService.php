<?php
/**
 * Meme Studio — SettingsService (M1). Typed access to the grouped settings
 * used across milestones (PRD §11). Thin wrapper over Settings::get/set so
 * callers never scatter raw key strings and defaults.
 */
declare(strict_types=1);

class SettingsService
{
    // --- General ---
    public static function siteName(): string
    {
        return (string) Settings::get('site_name', (string) config('app.name', 'Meme Studio'));
    }

    public static function currency(): string
    {
        return (string) Settings::get('currency', '৳');
    }

    public static function supportWhatsapp(): string
    {
        return (string) Settings::get('support_whatsapp', '');
    }

    public static function supportEmail(): string
    {
        return (string) Settings::get('support_email', '');
    }

    public static function maintenanceMode(): bool
    {
        return Settings::getBool('maintenance_mode', false);
    }

    // --- Trial / plans ---
    public static function trialDays(): int
    {
        return max(1, Settings::getInt('trial_days', 7));
    }

    public static function trialUsesPerFeature(): int
    {
        return max(0, Settings::getInt('trial_uses_per_feature', 15));
    }

    public static function trialFeatureSet(): string
    {
        return (string) Settings::get('trial_feature_set', 'pro'); // D4: Pro feature set
    }

    public static function oneYearDiscountPercent(): int
    {
        return max(0, min(100, Settings::getInt('one_year_discount_percent', 15))); // D3
    }

    public static function rememberDays(): int
    {
        return max(1, Settings::getInt('remember_days', (int) config('security.remember_days', 30)));
    }

    public static function deleteNoticeDays(): int
    {
        return max(1, Settings::getInt('delete_notice_days', 7)); // D14
    }

    // --- Tool presets / limits (Admin-changeable; §11) ---
    public static function govPhotoSize(): array
    {
        return ['width' => Settings::getInt('gov_photo_width', 300), 'height' => Settings::getInt('gov_photo_height', 300)];
    }

    public static function govSignatureSize(): array
    {
        return ['width' => Settings::getInt('gov_signature_width', 300), 'height' => Settings::getInt('gov_signature_height', 80)];
    }

    public static function govPhotoKbTarget(): int
    {
        return Settings::getInt('gov_photo_kb_target', 100);
    }

    public static function maxBulkFiles(): int
    {
        return Settings::getInt('max_bulk_files', (int) config('uploads.max_bulk_files', 50));
    }

    public static function maxImageMb(): int
    {
        return Settings::getInt('max_image_mb', (int) config('uploads.max_image_mb', 10));
    }

    public static function maxPdfMb(): int
    {
        return Settings::getInt('max_pdf_mb', (int) config('uploads.max_pdf_mb', 25));
    }

    public static function maxPdfPages(): int
    {
        return Settings::getInt('max_pdf_pages', (int) config('uploads.max_pdf_pages', 200));
    }
}
