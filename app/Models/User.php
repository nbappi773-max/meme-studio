<?php
/**
 * Meme Studio — User model (M1). Thin PDO model. find() always joins the
 * role name so Auth/RBAC never need a second query.
 */
declare(strict_types=1);

class User
{
    public function find(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT u.*, r.name AS role_name FROM users u
             JOIN roles r ON r.id = u.role_id WHERE u.id = :id',
            ['id' => $id]
        );
    }

    public function findByEmail(string $email): ?array
    {
        return Database::fetchOne(
            'SELECT u.*, r.name AS role_name FROM users u
             JOIN roles r ON r.id = u.role_id WHERE u.email = :email',
            ['email' => $email]
        );
    }

    public function findByEmailOrMobile(string $identifier): ?array
    {
        return Database::fetchOne(
            'SELECT u.*, r.name AS role_name FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.email = :id OR u.mobile = :id',
            ['id' => $identifier]
        );
    }

    public function findByShopAndRole(int $shopId, string $roleName): array
    {
        return Database::fetchAll(
            'SELECT u.*, r.name AS role_name FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.shop_id = :shop_id AND r.name = :role',
            ['shop_id' => $shopId, 'role' => $roleName]
        );
    }

    /** Create a user. Returns the new id. Password must already be hashed. */
    public function create(array $data): int
    {
        Database::execute(
            'INSERT INTO users (shop_id, role_id, name, mobile, email, password_hash, status, theme_preference, language)
             VALUES (:shop_id, :role_id, :name, :mobile, :email, :password_hash, :status, :theme_preference, :language)',
            [
                'shop_id' => $data['shop_id'] ?? null,
                'role_id' => $data['role_id'],
                'name' => $data['name'],
                'mobile' => $data['mobile'],
                'email' => $data['email'],
                'password_hash' => $data['password_hash'],
                'status' => $data['status'] ?? 'active',
                'theme_preference' => $data['theme_preference'] ?? 'system',
                'language' => $data['language'] ?? 'bn',
            ]
        );
        return (int) Database::lastInsertId();
    }

    public function update(int $id, array $fields): void
    {
        $allowed = ['name', 'mobile', 'email', 'status', 'theme_preference', 'language', 'photo_path', 'shop_id'];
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
        Database::execute('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = :id', $params);
        if (class_exists('Auth')) {
            Auth::clearCache(); // profile/theme/language changes must show immediately
        }
    }

    public function changePassword(int $id, string $newPassword): void
    {
        Database::execute(
            'UPDATE users SET password_hash = :hash WHERE id = :id',
            ['id' => $id, 'hash' => password_hash($newPassword, PASSWORD_DEFAULT)]
        );
        Auth::revokeRememberTokens($id); // password change ends saved logins (FR-SHOP-02)
    }

    public function roleIdByName(string $roleName): ?int
    {
        $row = Database::fetchOne('SELECT id FROM roles WHERE name = :name', ['name' => $roleName]);
        return $row === null ? null : (int) $row['id'];
    }

    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        $row = Database::fetchOne(
            'SELECT id FROM users WHERE email = :email' . ($exceptId !== null ? ' AND id != :except' : ''),
            array_filter(['email' => $email, 'except' => $exceptId], fn ($v) => $v !== null)
        );
        return $row !== null;
    }

    public function mobileExistsInShop(string $mobile, int $shopId, ?int $exceptId = null): bool
    {
        $params = ['mobile' => $mobile, 'shop_id' => $shopId];
        $sql = 'SELECT id FROM users WHERE mobile = :mobile AND shop_id = :shop_id';
        if ($exceptId !== null) {
            $sql .= ' AND id != :except';
            $params['except'] = $exceptId;
        }
        return Database::fetchOne($sql, $params) !== null;
    }
}
