<?php
/**
 * Meme Studio — Notifier (M1). In-app notices (PRD §9.3 FR-MAIL-02,
 * FR-ADMIN-02, D14). Every email event also appears as a notice, so a failed
 * email never hides the event. Ban/suspend/delete notices carry the reason
 * + effective date and are recorded in the notices table.
 */
declare(strict_types=1);

class Notifier
{
    /**
     * Create a notice for a shop. $type: info|payment|trial|ban|suspend|
     * delete|announcement. $reason + $effectiveDate for proper-notice actions.
     */
    public static function notice(int $shopId, string $type, string $title, string $body, ?string $reason = null, ?string $effectiveDate = null): int
    {
        Database::execute(
            'INSERT INTO notices (shop_id, type, title, body, reason, effective_date)
             VALUES (:shop_id, :type, :title, :body, :reason, :effective_date)',
            [
                'shop_id' => $shopId,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'reason' => $reason,
                'effective_date' => $effectiveDate,
            ]
        );
        return (int) Database::lastInsertId();
    }

    /** Proper-notice action (ban/suspend/delete): notice + email + activity log. */
    public static function properNotice(int $shopId, string $type, string $title, string $body, string $reason, string $effectiveDate, ?int $adminId, ?string $shopEmail, ?string $shopName): void
    {
        self::notice($shopId, $type, $title, $body, $reason, $effectiveDate);
        if ($shopEmail !== null && $shopEmail !== '') {
            MailService::send($shopEmail, 'shop_notice', [
                'name' => $shopName ?? '',
                'notice_type' => $title,
                'notice_body' => $body . "\n\nReason: " . $reason,
                'effective_date' => $effectiveDate,
            ], $shopId);
        }
        Activity::log($adminId, 'admin.shop_' . $type, 'shop', $shopId, $reason . ' | effective ' . $effectiveDate);
    }

    /** Unread notices for a shop (dashboard bell, M2). */
    public static function unreadForShop(int $shopId, int $limit = 20): array
    {
        return Database::fetchAll(
            'SELECT * FROM notices WHERE shop_id = :shop_id AND is_read = 0
             ORDER BY created_at DESC, id DESC LIMIT ' . max(1, min(100, $limit)),
            ['shop_id' => $shopId]
        );
    }

    public static function markRead(int $noticeId, int $shopId): void
    {
        // shop_id in the WHERE clause: a shop can only mark its own notices read.
        Database::execute(
            'UPDATE notices SET is_read = 1 WHERE id = :id AND shop_id = :shop_id',
            ['id' => $noticeId, 'shop_id' => $shopId]
        );
    }
}
