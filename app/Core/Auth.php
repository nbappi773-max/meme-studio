<?php
/**
 * Meme Studio — Auth (M1). Session login, remember-me (FR-SHOP-02),
 * forgot/reset via password_resets, ban/suspend blocks login + kills tokens.
 * Passwords: password_hash()/password_verify() only. Remember tokens: only
 * the SHA-256 hash is stored server-side (remember_tokens table).
 */
declare(strict_types=1);

class Auth
{
    private const SESSION_KEY = 'user_id';

    /** Per-request cache of the current user row (t() calls Auth::user() often). */
    private static ?array $cachedUser = null;
    private static bool $cacheLoaded = false;

    /** Current signed-in user row (with role name + shop), or null. */
    public static function user(): ?array
    {
        if (self::$cacheLoaded) {
            return self::$cachedUser;
        }
        self::$cacheLoaded = true;
        $id = $_SESSION[self::SESSION_KEY] ?? null;
        if ($id === null) {
            return self::$cachedUser = null;
        }
        $user = (new User())->find((int) $id);
        if ($user === null) {
            unset($_SESSION[self::SESSION_KEY]);
            return self::$cachedUser = null;
        }
        return self::$cachedUser = $user;
    }

    /** Drop the per-request cache (after login/logout/profile update). */
    public static function clearCache(): void
    {
        self::$cachedUser = null;
        self::$cacheLoaded = false;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isSuperAdmin(?array $user = null): bool
    {
        $user ??= self::user();
        return $user !== null && ($user['role_name'] ?? '') === 'super_admin';
    }

    /** Post-login home: super admin -> admin dashboard (M6); shop -> shop dashboard (M2).
     * M7: was 'admin/profile' (M1, before the Admin dashboard existed). */
    public static function homeRoute(): string
    {
        return self::isSuperAdmin() ? 'admin/dashboard' : 'shop/dashboard';
    }

    /**
     * Attempt login by email OR mobile + password.
     * Returns the user row on success, null on failure. Banned/suspended
     * users are refused here AND have their remember tokens revoked.
     */
    public static function attempt(string $identifier, string $password, bool $remember = false): ?array
    {
        $user = (new User())->findByEmailOrMobile($identifier);
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            return null;
        }
        if (in_array($user['status'], ['banned', 'suspended'], true)) {
            self::revokeRememberTokens((int) $user['id']);
            return null;
        }
        self::login($user, $remember);
        return $user;
    }

    /** Establish the session for an already-verified user. */
    public static function login(array $user, bool $remember = false): void
    {
        session_regenerate_id(true); // session fixation protection
        self::clearCache();
        $_SESSION[self::SESSION_KEY] = (int) $user['id'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['locale'] = $user['language'] ?? 'bn';
        $_SESSION['theme_preference'] = $user['theme_preference'] ?? 'system';
        Database::execute(
            'UPDATE users SET last_login_at = NOW() WHERE id = :id',
            ['id' => $user['id']]
        );
        Activity::log((int) $user['id'], 'auth.login', 'user', (int) $user['id'], null);
        if ($remember) {
            self::issueRememberToken((int) $user['id']);
        }
    }

    public static function logout(): void
    {
        $user = self::user();
        if ($user !== null) {
            self::revokeRememberTokens((int) $user['id'], self::rememberCookieToken());
            Activity::log((int) $user['id'], 'auth.logout', 'user', (int) $user['id'], null);
        }
        self::clearRememberCookie();
        $_SESSION = [];
        self::clearCache();
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    // ---------- Remember-me (FR-SHOP-02) ----------

    public static function rememberCookieName(): string
    {
        return 'meme_studio_remember';
    }

    private static function rememberCookieToken(): ?string
    {
        $token = $_COOKIE[self::rememberCookieName()] ?? null;
        return is_string($token) && $token !== '' ? $token : null;
    }

    private static function rememberDays(): int
    {
        return max(1, Settings::getInt('remember_days', (int) config('security.remember_days', 30)));
    }

    private static function issueRememberToken(int $userId): void
    {
        $token = bin2hex(random_bytes(32));
        $days = self::rememberDays();
        Database::execute(
            'INSERT INTO remember_tokens (user_id, token_hash, user_agent, expires_at)
             VALUES (:user_id, :hash, :ua, DATE_ADD(NOW(), INTERVAL :days DAY))',
            [
                'user_id' => $userId,
                'hash'    => hash('sha256', $token),
                'ua'      => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
                'days'    => $days,
            ]
        );
        setcookie(
            self::rememberCookieName(),
            $token,
            time() + $days * 86400,
            '/',
            '',
            (bool) config('session.secure', false),
            true // HttpOnly — JS (incl. theme.js) must never read this cookie.
        );
    }

    /**
     * Try to restore a session from the remember-me cookie.
     * Called once per request in public/index.php before routing.
     * Returns true when a session was restored.
     */
    public static function loginFromRememberCookie(): bool
    {
        if (self::check()) {
            return true;
        }
        $token = self::rememberCookieToken();
        if ($token === null) {
            return false;
        }
        $row = Database::fetchOne(
            'SELECT rt.*, u.status, u.language, u.theme_preference
             FROM remember_tokens rt
             JOIN users u ON u.id = rt.user_id
             WHERE rt.token_hash = :hash AND rt.expires_at > NOW()',
            ['hash' => hash('sha256', $token)]
        );
        if ($row === null || in_array($row['status'], ['banned', 'suspended'], true)) {
            self::clearRememberCookie();
            return false;
        }
        $user = (new User())->find((int) $row['user_id']);
        if ($user === null) {
            self::clearRememberCookie();
            return false;
        }
        // Rotate the token on each use (single-use token hygiene).
        Database::execute('DELETE FROM remember_tokens WHERE id = :id', ['id' => $row['id']]);
        self::login($user, true);
        return true;
    }

    /** Revoke all tokens for a user, or just the one matching $rawToken. */
    public static function revokeRememberTokens(int $userId, ?string $rawToken = null): void
    {
        if ($rawToken !== null) {
            Database::execute(
                'DELETE FROM remember_tokens WHERE user_id = :user_id AND token_hash = :hash',
                ['user_id' => $userId, 'hash' => hash('sha256', $rawToken)]
            );
            return;
        }
        Database::execute('DELETE FROM remember_tokens WHERE user_id = :user_id', ['user_id' => $userId]);
    }

    private static function clearRememberCookie(): void
    {
        setcookie(self::rememberCookieName(), '', time() - 42000, '/', '', (bool) config('session.secure', false), true);
    }

    // ---------- Password reset (FR-SHOP-02) ----------

    /** Create a reset token (60 min) and return the raw token for the email link. */
    public static function createPasswordReset(string $email): ?string
    {
        $user = (new User())->findByEmail($email);
        if ($user === null) {
            return null; // Caller shows the same message either way (no enumeration).
        }
        $token = bin2hex(random_bytes(32));
        Database::execute('DELETE FROM password_resets WHERE email = :email', ['email' => $email]);
        Database::execute(
            'INSERT INTO password_resets (email, token_hash, expires_at)
             VALUES (:email, :hash, DATE_ADD(NOW(), INTERVAL 60 MINUTE))',
            ['email' => $email, 'hash' => hash('sha256', $token)]
        );
        return $token;
    }

    /** Validate a reset token; returns the email or null. */
    public static function validatePasswordReset(string $token): ?string
    {
        $row = Database::fetchOne(
            'SELECT email FROM password_resets WHERE token_hash = :hash AND expires_at > NOW()',
            ['hash' => hash('sha256', $token)]
        );
        return $row['email'] ?? null;
    }

    /** Consume a reset token and set a new password. Revokes remember tokens. */
    public static function resetPassword(string $token, string $newPassword): bool
    {
        $email = self::validatePasswordReset($token);
        if ($email === null) {
            return false;
        }
        $user = (new User())->findByEmail($email);
        if ($user === null) {
            return false;
        }
        Database::execute(
            'UPDATE users SET password_hash = :hash WHERE id = :id',
            ['id' => $user['id'], 'hash' => password_hash($newPassword, PASSWORD_DEFAULT)]
        );
        Database::execute('DELETE FROM password_resets WHERE email = :email', ['email' => $email]);
        self::revokeRememberTokens((int) $user['id']); // password change ends saved logins
        Activity::log((int) $user['id'], 'auth.password_reset', 'user', (int) $user['id'], null);
        return true;
    }
}
