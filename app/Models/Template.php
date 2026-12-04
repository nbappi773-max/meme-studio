<?php
/**
 * Meme Studio — Template model (M3). System templates from the `templates`
 * table (PRD §8.14, FR-TPL-01). Read-only for shops; Admin CRUD is M6.
 * layout_data is JSON: {design, supports_photo, paper, html, fields[]}.
 * A field: {key, label_en, label_bn, type, required, options[]}.
 */
declare(strict_types=1);

class Template
{
    public function find(int $id): ?array
    {
        $row = Database::fetchOne('SELECT * FROM templates WHERE id = :id', ['id' => $id]);
        return $row === null ? null : $this->decode($row);
    }

    /** Active system templates in one category, in id order. */
    public function forCategory(int $categoryId): array
    {
        $rows = Database::fetchAll(
            'SELECT * FROM templates WHERE category_id = :cat AND is_active = 1 ORDER BY id ASC',
            ['cat' => $categoryId]
        );
        return array_map([$this, 'decode'], $rows);
    }

    /** All active system templates, grouped by category id. */
    public function allGrouped(): array
    {
        $rows = Database::fetchAll(
            'SELECT * FROM templates WHERE is_active = 1 ORDER BY category_id ASC, id ASC'
        );
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['category_id']][] = $this->decode($row);
        }
        return $grouped;
    }

    /** All 10 active categories (seeded by M1). */
    public static function categories(): array
    {
        return Database::fetchAll(
            'SELECT * FROM template_categories WHERE is_active = 1 ORDER BY display_order ASC, id ASC'
        );
    }

    /** Count of active system templates per category id. */
    public static function countsByCategory(): array
    {
        $rows = Database::fetchAll(
            'SELECT category_id, COUNT(*) AS n FROM templates WHERE is_active = 1 GROUP BY category_id'
        );
        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['category_id']] = (int) $row['n'];
        }
        return $out;
    }

    /** Decode layout_data JSON into an array (empty array when absent/invalid). */
    public function decode(array $row): array
    {
        $layout = json_decode((string) ($row['layout_data'] ?? ''), true);
        $row['layout'] = is_array($layout) ? $layout : [];
        $row['layout_html'] = (string) ($row['layout']['html'] ?? '');
        $row['fields'] = is_array($row['layout']['fields'] ?? null) ? $row['layout']['fields'] : [];
        $row['paper'] = (string) ($row['layout']['paper'] ?? 'A4');
        $row['supports_photo'] = !empty($row['layout']['supports_photo']);
        return $row;
    }

    /** Localised name for the current locale. */
    public static function displayName(array $template): string
    {
        return current_locale() === 'bn' ? (string) $template['name_bn'] : (string) $template['name_en'];
    }
}
