<?php
/**
 * Meme Studio — Service model (M2). The shop's own price list
 * (FR-PRICE-01/02, PRD §7.4). Prices belong to one shop only.
 * Starter list (FR-PRICE-02): shops already exist via M1 registration, so
 * the starter services are seeded on the FIRST visit to the services page
 * when the shop has none (ServiceController calls seedStarterIfEmpty()).
 * Names are bilingual (English + Bangla) so they read correctly in both
 * locales until the shop edits them.
 */
declare(strict_types=1);

class Service
{
    /** Starter price list seeded once per shop (FR-PRICE-02). Prices in taka. */
    public const STARTER_SERVICES = [
        ['name' => 'Photocopy — ফটোকপি', 'unit' => 'page', 'default_price' => 2.00],
        ['name' => 'Print (B/W) — প্রিন্ট (সাদা-কালো)', 'unit' => 'page', 'default_price' => 5.00],
        ['name' => 'Print (Colour) — প্রিন্ট (রঙিন)', 'unit' => 'page', 'default_price' => 10.00],
        ['name' => 'Passport photo sheet — পাসপোর্ট ছবির শিট', 'unit' => 'sheet', 'default_price' => 100.00],
        ['name' => 'Lamination — ল্যামিনেটিং', 'unit' => 'piece', 'default_price' => 30.00],
        ['name' => 'CV print — সিভি প্রিন্ট', 'unit' => 'page', 'default_price' => 50.00],
        ['name' => 'ID card print — আইডি কার্ড প্রিন্ট', 'unit' => 'piece', 'default_price' => 80.00],
        ['name' => 'Scanning — স্ক্যানিং', 'unit' => 'page', 'default_price' => 5.00],
    ];

    public function findForShop(int $id, int $shopId): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM services WHERE id = :id AND shop_id = :shop_id',
            ['id' => $id, 'shop_id' => $shopId]
        );
    }

    public function allForShop(int $shopId, bool $activeOnly = false): array
    {
        $sql = 'SELECT * FROM services WHERE shop_id = :shop_id';
        if ($activeOnly) {
            $sql .= ' AND is_active = 1';
        }
        return Database::fetchAll($sql . ' ORDER BY name ASC', ['shop_id' => $shopId]);
    }

    public function countForShop(int $shopId): int
    {
        $row = Database::fetchOne(
            'SELECT COUNT(*) AS n FROM services WHERE shop_id = :shop_id',
            ['shop_id' => $shopId]
        );
        return (int) ($row['n'] ?? 0);
    }

    /** Seed the starter list once; returns how many rows were inserted. */
    public function seedStarterIfEmpty(int $shopId): int
    {
        if ($this->countForShop($shopId) > 0) {
            return 0;
        }
        $inserted = 0;
        foreach (self::STARTER_SERVICES as $service) {
            $this->create($shopId, $service);
            $inserted++;
        }
        return $inserted;
    }

    public function create(int $shopId, array $data): int
    {
        Database::execute(
            'INSERT INTO services (shop_id, name, unit, default_price, is_active)
             VALUES (:shop_id, :name, :unit, :price, :active)',
            [
                'shop_id' => $shopId,
                'name' => $data['name'],
                'unit' => $data['unit'] ?? 'piece',
                'price' => $data['default_price'] ?? 0,
                'active' => isset($data['is_active']) ? (int) $data['is_active'] : 1,
            ]
        );
        return (int) Database::lastInsertId();
    }

    public function update(int $id, int $shopId, array $data): void
    {
        Database::execute(
            'UPDATE services SET name = :name, unit = :unit, default_price = :price, is_active = :active
             WHERE id = :id AND shop_id = :shop_id',
            [
                'id' => $id,
                'shop_id' => $shopId,
                'name' => $data['name'],
                'unit' => $data['unit'] ?? 'piece',
                'price' => $data['default_price'] ?? 0,
                'active' => isset($data['is_active']) ? (int) $data['is_active'] : 1,
            ]
        );
    }

    public function delete(int $id, int $shopId): void
    {
        // job_items.service_id is SET NULL — past jobs keep their snapshot name.
        Database::execute(
            'DELETE FROM services WHERE id = :id AND shop_id = :shop_id',
            ['id' => $id, 'shop_id' => $shopId]
        );
    }
}
