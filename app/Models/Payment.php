<?php
/**
 * Meme Studio — Payment model (M5). Manual mobile-banking submissions
 * (PRD §10.4, FR-PAY-01–04). Status: pending | confirmed | rejected.
 * Rejected rows are NEVER deleted — they stay visible with the reason.
 * duplicate_flag (migration 005) marks a transaction ID that was already
 * used by a pending or confirmed payment (FR-PAY-03).
 */
declare(strict_types=1);

class Payment
{
    public function find(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT p.*, pl.name_en AS plan_name_en, pl.name_bn AS plan_name_bn,
                    pm.name AS method_label
             FROM payments p
             LEFT JOIN plans pl ON pl.id = p.plan_id
             LEFT JOIN payment_methods pm ON pm.id = p.payment_method_id
             WHERE p.id = :id',
            ['id' => $id]
        );
    }

    /** A shop's own payments, newest first (FR-PAY-04 history). */
    public function forShop(int $shopId, int $limit = 50): array
    {
        return Database::fetchAll(
            'SELECT p.*, pl.name_en AS plan_name_en, pl.name_bn AS plan_name_bn,
                    pm.name AS method_label
             FROM payments p
             LEFT JOIN plans pl ON pl.id = p.plan_id
             LEFT JOIN payment_methods pm ON pm.id = p.payment_method_id
             WHERE p.shop_id = :shop_id ORDER BY p.created_at DESC, p.id DESC
             LIMIT ' . max(1, (int) $limit),
            ['shop_id' => $shopId]
        );
    }

    /** Admin queue: every pending payment, oldest first (FIFO verification). */
    public function pendingQueue(): array
    {
        return Database::fetchAll(
            "SELECT p.*, s.name AS shop_name, pl.name_en AS plan_name_en,
                    pl.name_bn AS plan_name_bn, pm.name AS method_label
             FROM payments p
             JOIN shops s ON s.id = p.shop_id
             LEFT JOIN plans pl ON pl.id = p.plan_id
             LEFT JOIN payment_methods pm ON pm.id = p.payment_method_id
             WHERE p.status = 'pending' ORDER BY p.created_at ASC, p.id ASC"
        );
    }

    /**
     * True when this transaction ID was already submitted in a payment that
     * is still pending or already confirmed. Rejected submissions do NOT
     * count — a shop may correct and resubmit the same transaction.
     */
    public static function duplicateExists(string $transactionId): bool
    {
        $row = Database::fetchOne(
            "SELECT id FROM payments WHERE transaction_id = :txn
             AND status IN ('pending', 'confirmed') LIMIT 1",
            ['txn' => $transactionId]
        );
        return $row !== null;
    }

    /** Insert a pending submission. Returns the new id. */
    public function create(array $data): int
    {
        Database::execute(
            'INSERT INTO payments (shop_id, plan_id, duration, amount, payment_method_id,
                 method_name, sender_number, transaction_id, status, duplicate_flag)
             VALUES (:shop_id, :plan_id, :duration, :amount, :payment_method_id,
                 :method_name, :sender_number, :transaction_id, :status, :duplicate_flag)',
            [
                'shop_id' => $data['shop_id'],
                'plan_id' => $data['plan_id'],
                'duration' => $data['duration'],
                'amount' => $data['amount'],
                'payment_method_id' => $data['payment_method_id'],
                'method_name' => $data['method_name'],
                'sender_number' => $data['sender_number'],
                'transaction_id' => $data['transaction_id'],
                'status' => $data['status'] ?? 'pending',
                'duplicate_flag' => $data['duplicate_flag'] ?? 0,
            ]
        );
        return (int) Database::lastInsertId();
    }

    /** Mark confirmed: link the subscription + verifier + timestamp. */
    public function markConfirmed(int $id, int $subscriptionId, int $adminId): void
    {
        Database::execute(
            "UPDATE payments SET status = 'confirmed', subscription_id = :sub_id,
             verified_by = :admin_id, verified_at = NOW() WHERE id = :id",
            ['sub_id' => $subscriptionId, 'admin_id' => $adminId, 'id' => $id]
        );
    }

    /** Mark rejected with the Admin's reason (never deleted — FR-PAY-03). */
    public function markRejected(int $id, int $adminId, string $reason): void
    {
        Database::execute(
            "UPDATE payments SET status = 'rejected', rejection_reason = :reason,
             verified_by = :admin_id, verified_at = NOW() WHERE id = :id",
            ['reason' => $reason, 'admin_id' => $adminId, 'id' => $id]
        );
    }
}
