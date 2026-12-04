<?php
/**
 * Meme Studio — Subscription model (M5). One row per paid period
 * (PRD §10, §14). A shop has at most one 'active' row at a time;
 * expired rows stay as the subscription history (FR-PAY-04).
 * Duration is exactly '6mo' | '1yr' (§10.1).
 */
declare(strict_types=1);

class Subscription
{
    public function find(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM subscriptions WHERE id = :id', ['id' => $id]);
    }

    /** The shop's currently active subscription, if any. */
    public function activeForShop(int $shopId): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM subscriptions WHERE shop_id = :shop_id
             AND status = 'active' AND expires_at > NOW()
             ORDER BY expires_at DESC LIMIT 1",
            ['shop_id' => $shopId]
        );
    }

    /** Full subscription history for a shop, newest first (FR-PAY-04). */
    public function forShop(int $shopId, int $limit = 50): array
    {
        return Database::fetchAll(
            'SELECT s.*, p.name_en, p.name_bn FROM subscriptions s
             LEFT JOIN plans p ON p.id = s.plan_id
             WHERE s.shop_id = :shop_id ORDER BY s.created_at DESC, s.id DESC
             LIMIT ' . max(1, (int) $limit),
            ['shop_id' => $shopId]
        );
    }

    /** Create a paid period. Returns the new id. */
    public function create(array $data): int
    {
        Database::execute(
            'INSERT INTO subscriptions (shop_id, plan_id, duration, amount, starts_at, expires_at, status)
             VALUES (:shop_id, :plan_id, :duration, :amount, :starts_at, :expires_at, :status)',
            [
                'shop_id' => $data['shop_id'],
                'plan_id' => $data['plan_id'],
                'duration' => $data['duration'],
                'amount' => $data['amount'],
                'starts_at' => $data['starts_at'],
                'expires_at' => $data['expires_at'],
                'status' => $data['status'] ?? 'active',
            ]
        );
        return (int) Database::lastInsertId();
    }

    /** Extend / re-term an existing row in place (same-plan renewal). */
    public function update(int $id, array $fields): void
    {
        $allowed = ['plan_id', 'duration', 'amount', 'starts_at', 'expires_at', 'status'];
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
        Database::execute('UPDATE subscriptions SET ' . implode(', ', $sets) . ' WHERE id = :id', $params);
    }

    /** Move the expiry of one subscription row (Admin manual extend). */
    public function updateExpires(int $id, string $expiresAt): void
    {
        Database::execute(
            'UPDATE subscriptions SET expires_at = :expires_at WHERE id = :id',
            ['expires_at' => $expiresAt, 'id' => $id]
        );
    }

    /** Flip an active row to expired (expiry transition, §10.3). */
    public function markExpired(int $id): void
    {
        Database::execute(
            "UPDATE subscriptions SET status = 'expired' WHERE id = :id AND status = 'active'",
            ['id' => $id]
        );
    }
}
