<?php
/**
 * Meme Studio — Activity (M1). Audit trail (PRD §6.1, FR-RBAC-02).
 * Log every login, plan/price change, payment confirm/reject, tool publish,
 * ban/suspend/delete. Visible in the Admin Panel (M6).
 */
declare(strict_types=1);

class Activity
{
    public static function log(?int $actorId, string $action, string $targetType, ?int $targetId, ?string $detail): void
    {
        try {
            Database::execute(
                'INSERT INTO activity_logs (actor_id, action, target_type, target_id, detail, ip_address)
                 VALUES (:actor_id, :action, :target_type, :target_id, :detail, :ip)',
                [
                    'actor_id' => $actorId,
                    'action' => $action,
                    'target_type' => $targetType,
                    'target_id' => $targetId,
                    'detail' => $detail,
                    'ip' => substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45),
                ]
            );
        } catch (Throwable) {
            // Audit logging must never break the action it records.
            error_log('Meme Studio activity log failed: ' . $action . ' / ' . $targetType);
        }
    }

    /** Recent entries for the Admin log screen (M6). */
    public static function recent(int $limit = 100, int $offset = 0): array
    {
        $limit = max(1, min(500, $limit));
        $offset = max(0, $offset);
        return Database::fetchAll(
            'SELECT al.*, u.name AS actor_name FROM activity_logs al
             LEFT JOIN users u ON u.id = al.actor_id
             ORDER BY al.created_at DESC, al.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset
        );
    }
}
