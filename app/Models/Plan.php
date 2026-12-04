<?php
/**
 * Meme Studio — Plan model (M1). Plan tiers + limits (PRD §10).
 * Prices/limits live in the DB and are Admin-changeable (FR-CFG-01/02);
 * limit numbers are finalised at M5 (D15) — M1 seeds the launch defaults.
 */
declare(strict_types=1);

class Plan
{
    public function find(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM plans WHERE id = :id', ['id' => $id]);
    }

    public function findBySlug(string $slug): ?array
    {
        return Database::fetchOne('SELECT * FROM plans WHERE slug = :slug', ['slug' => $slug]);
    }

    /** Active plans for pricing display / checkout (reads live data — FR-CFG-01). */
    public function active(): array
    {
        return Database::fetchAll('SELECT * FROM plans WHERE is_active = 1 ORDER BY display_order ASC, id ASC');
    }

    public function all(): array
    {
        return Database::fetchAll('SELECT * FROM plans ORDER BY display_order ASC, id ASC');
    }

    /** 1-year price from the 6-month price and the Admin discount (D3). */
    public static function yearlyPriceFrom(float $sixMonthPrice, int $discountPercent): float
    {
        return round(2 * $sixMonthPrice * (1 - $discountPercent / 100), 2);
    }

    public function displayName(array $plan): string
    {
        return current_locale() === 'bn' ? (string) $plan['name_bn'] : (string) $plan['name_en'];
    }
}
