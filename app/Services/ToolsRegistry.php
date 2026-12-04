<?php
/**
 * Meme Studio — ToolsRegistry (M1). The tools table is the publishing path
 * (PRD §9.2, FR-ADMIN-08/09). The Shop tools home renders from this only;
 * a tool outside the plan shows LOCKED with an upgrade message, never
 * vanishes silently (FR-TOOL-24).
 */
declare(strict_types=1);

class ToolsRegistry
{
    /** All 20 tool keys, in registry order (ARCHITECTURE.md §7). */
    public static function allKeys(): array
    {
        return [
            'passport', 'idcard', 'a4doc', 'cv', 'docs', 'govphoto', 'bijoy',
            'pdf_merge', 'pdf_split', 'pdf_reorder', 'pdf_compress',
            'pdf_to_image', 'pdf_to_text', 'pdf_pagenum',
            'img_resize', 'img_compress', 'img_convert', 'img_to_pdf',
            'ocr', 'templates',
        ];
    }

    /** Every registry row, ordered for display. */
    public static function all(): array
    {
        return Database::fetchAll('SELECT * FROM tools ORDER BY display_order ASC, id ASC');
    }

    public static function findByKey(string $key): ?array
    {
        return Database::fetchOne('SELECT * FROM tools WHERE `key` = :k', ['k' => $key]);
    }

    /** Plan ids included in a tool row (plans JSON column). */
    public static function plansFor(array $tool): array
    {
        $decoded = json_decode((string) ($tool['plans'] ?? '[]'), true);
        return is_array($decoded) ? array_map('intval', $decoded) : [];
    }

    /**
     * Tools published for a shop's plan. $isTrial = shop is on trial.
     * Returns rows with an added 'locked' flag: published + in-plan + (trial
     * allows it) => usable; otherwise locked (shown, not hidden — FR-TOOL-24).
     */
    public static function publishedForPlan(?int $planId, bool $isTrial): array
    {
        $tools = self::all();
        $out = [];
        foreach ($tools as $tool) {
            if ((int) $tool['published'] !== 1) {
                continue;
            }
            $locked = false;
            $lockReason = '';
            if ($planId !== null && !in_array($planId, self::plansFor($tool), true)) {
                $locked = true;
                $lockReason = 'plan';
            }
            if ($isTrial && (int) $tool['trial_available'] !== 1) {
                $locked = true;
                $lockReason = 'trial';
            }
            $tool['locked'] = $locked;
            $tool['lock_reason'] = $lockReason;
            $out[] = $tool;
        }
        return $out;
    }

    /** Display name in the current locale. */
    public static function displayName(array $tool): string
    {
        return current_locale() === 'bn' ? (string) $tool['name_bn'] : (string) $tool['name_en'];
    }

    /** Display description in the current locale. */
    public static function displayDescription(array $tool): string
    {
        $field = current_locale() === 'bn' ? 'description_bn' : 'description_en';
        return (string) ($tool[$field] ?? '');
    }
}
