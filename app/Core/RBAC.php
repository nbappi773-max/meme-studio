<?php
/**
 * Meme Studio — RBAC (M1). DB-driven permissions (PRD §6, FR-RBAC-01/02).
 * Roles: super_admin, shop_owner, staff. Staff defaults per §6.2 (seeded in
 * database/seed.sql; the Admin may change them without a code change).
 * Owner has every shop permission; Super Admin has admin.* (and nothing
 * shop-scoped — Admin never sees shop data through shop routes).
 */
declare(strict_types=1);

class RBAC
{
    /** @var array<int, string[]> role_id => permission keys, per request. */
    private static array $cache = [];

    /** All permission keys currently granted to this user. */
    public static function permissionsForUser(array $user): array
    {
        $roleId = (int) $user['role_id'];
        if (isset(self::$cache[$roleId])) {
            return self::$cache[$roleId];
        }
        $rows = Database::fetchAll(
            'SELECT p.`key` FROM role_permissions rp
             JOIN permissions p ON p.id = rp.permission_id
             WHERE rp.role_id = :role_id',
            ['role_id' => $roleId]
        );
        $keys = array_column($rows, 'key');
        // Shop Owner implicitly holds every shop permission (not admin.*).
        if (($user['role_name'] ?? '') === 'shop_owner') {
            $shopKeys = array_column(
                Database::fetchAll("SELECT `key` FROM permissions WHERE `key` NOT LIKE 'admin.%'"),
                'key'
            );
            $keys = array_values(array_unique(array_merge($keys, $shopKeys)));
        }
        self::$cache[$roleId] = $keys;
        return $keys;
    }

    public static function can(string $permission, ?array $user = null): bool
    {
        $user ??= Auth::user();
        if ($user === null) {
            return false;
        }
        if (($user['role_name'] ?? '') === 'super_admin') {
            return str_starts_with($permission, 'admin.') || $permission === 'profile.view';
        }
        return in_array($permission, self::permissionsForUser($user), true);
    }

    /** Deny with 403 view when the user lacks $permission. */
    public static function requirePermission(string $permission, ?array $user = null): void
    {
        if (!self::can($permission, $user)) {
            http_response_code(403);
            $user ??= Auth::user();
            View::render('errors/403', ['title' => t('error.forbidden')], self::isAdminUser($user) ? 'admin' : 'shop');
            exit;
        }
    }

    private static function isAdminUser(?array $user): bool
    {
        return $user !== null && ($user['role_name'] ?? '') === 'super_admin';
    }

    /** Clear the per-request permission cache (after an Admin changes a role). */
    public static function clearCache(): void
    {
        self::$cache = [];
    }
}
