<?php
/**
 * Meme Studio — ShopTemplate model (M3). A shop's own templates
 * (PRD §8.14, FR-TPL-02). Private to the shop that created them: every
 * query is scoped by shop_id, so no other shop can see or use them.
 * Created blank, or by copying a system template (copyFromSystem()).
 */
declare(strict_types=1);

class ShopTemplate
{
    public function find(int $id, int $shopId): ?array
    {
        $row = Database::fetchOne(
            'SELECT * FROM shop_templates WHERE id = :id AND shop_id = :shop_id',
            ['id' => $id, 'shop_id' => $shopId]
        );
        return $row === null ? null : $this->decode($row);
    }

    /** All of one shop's templates, newest first (optionally one category). */
    public function forShop(int $shopId, ?int $categoryId = null): array
    {
        if ($categoryId !== null) {
            $rows = Database::fetchAll(
                'SELECT * FROM shop_templates WHERE shop_id = :shop_id AND category_id = :cat ORDER BY updated_at DESC, id DESC',
                ['shop_id' => $shopId, 'cat' => $categoryId]
            );
        } else {
            $rows = Database::fetchAll(
                'SELECT * FROM shop_templates WHERE shop_id = :shop_id ORDER BY updated_at DESC, id DESC',
                ['shop_id' => $shopId]
            );
        }
        return array_map([$this, 'decode'], $rows);
    }

    /** Create a shop template. $layout is stored as JSON. Returns the new id. */
    public function create(int $shopId, ?int $categoryId, string $name, array $layout, int $createdBy): int
    {
        Database::execute(
            'INSERT INTO shop_templates (shop_id, category_id, name, layout_data, created_by)
             VALUES (:shop_id, :cat, :name, :layout, :by)',
            [
                'shop_id' => $shopId,
                'cat' => $categoryId,
                'name' => $name,
                'layout' => json_encode($layout, JSON_UNESCAPED_UNICODE),
                'by' => $createdBy,
            ]
        );
        return (int) Database::lastInsertId();
    }

    /** Copy a system template into this shop's own templates. Returns new id. */
    public function copyFromSystem(int $shopId, array $systemTemplate, string $name, int $createdBy): int
    {
        return $this->create(
            $shopId,
            (int) $systemTemplate['category_id'],
            $name,
            $systemTemplate['layout'],
            $createdBy
        );
    }

    public function update(int $id, int $shopId, ?int $categoryId, string $name, array $layout): void
    {
        Database::execute(
            'UPDATE shop_templates SET category_id = :cat, name = :name, layout_data = :layout WHERE id = :id AND shop_id = :shop_id',
            [
                'id' => $id,
                'shop_id' => $shopId,
                'cat' => $categoryId,
                'name' => $name,
                'layout' => json_encode($layout, JSON_UNESCAPED_UNICODE),
            ]
        );
    }

    public function delete(int $id, int $shopId): void
    {
        Database::execute(
            'DELETE FROM shop_templates WHERE id = :id AND shop_id = :shop_id',
            ['id' => $id, 'shop_id' => $shopId]
        );
    }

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
}
