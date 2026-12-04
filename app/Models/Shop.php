<?php
/**
 * Meme Studio — Shop model (M1). One row per shop (tenant). Every shop-owned
 * query elsewhere must scope by shop_id from the session user (ARCH §4).
 */
declare(strict_types=1);

class Shop
{
    public function find(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT s.*, p.name_en AS plan_name_en, p.name_bn AS plan_name_bn
             FROM shops s LEFT JOIN plans p ON p.id = s.current_plan_id WHERE s.id = :id',
            ['id' => $id]
        );
    }

    public function findByOwnerUserId(int $ownerUserId): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM shops WHERE owner_user_id = :owner_user_id',
            ['owner_user_id' => $ownerUserId]
        );
    }

    /** Create a shop row. Returns the new id. */
    public function create(array $data): int
    {
        Database::execute(
            'INSERT INTO shops (owner_user_id, name, address, phone, status, trial_ends_at, current_plan_id, subscription_expires_at)
             VALUES (:owner_user_id, :name, :address, :phone, :status, :trial_ends_at, :current_plan_id, :subscription_expires_at)',
            [
                'owner_user_id' => $data['owner_user_id'],
                'name' => $data['name'],
                'address' => $data['address'] ?? null,
                'phone' => $data['phone'] ?? null,
                'status' => $data['status'] ?? 'active',
                'trial_ends_at' => $data['trial_ends_at'] ?? null,
                'current_plan_id' => $data['current_plan_id'] ?? null,
                'subscription_expires_at' => $data['subscription_expires_at'] ?? null,
            ]
        );
        return (int) Database::lastInsertId();
    }

    public function update(int $id, array $fields): void
    {
        $allowed = ['name', 'address', 'phone', 'logo_path', 'status', 'trial_ends_at', 'current_plan_id', 'subscription_expires_at', 'storage_used_bytes'];
        $sets = [];
        $params = ['id' => $id];
        foreach ($fields as $key => $value) {
            if (!in_array($key, $allowed, true)) {
                continue;
            }
            $sets[] = '`' . $key . '` = :' . $key;
            $params[$key] = $value;
        }
        if ($sets === []) {
            return;
        }
        Database::execute('UPDATE shops SET ' . implode(', ', $sets) . ' WHERE id = :id', $params);
    }

    /** All shops for the Admin list (M6). Paginated. */
    public static function all(int $limit = 50, int $offset = 0): array
    {
        return Database::fetchAll(
            'SELECT s.*, u.name AS owner_name, u.email AS owner_email
             FROM shops s JOIN users u ON u.id = s.owner_user_id
             ORDER BY s.created_at DESC LIMIT ' . max(1, (int) $limit) . ' OFFSET ' . max(0, (int) $offset)
        );
    }
}
