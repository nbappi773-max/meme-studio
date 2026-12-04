<?php
/**
 * Meme Studio — Settings (M1). DB-backed key/value store, cached per request.
 * Every commercial number (prices, limits, trial days, SMTP, support contact)
 * comes from settings, NEVER hard-coded (PRD §11, FR-CFG-01/02).
 * NOTE: SMTP *password* is NOT a setting — it lives only in .env (FR-MAIL-01).
 */
declare(strict_types=1);

class Settings
{
    /** @var array<string,string|null>|null Per-request cache. */
    private static ?array $cache = null;

    public static function get(string $key, mixed $default = null): mixed
    {
        if (self::$cache === null) {
            self::loadAll();
        }
        return self::$cache[$key] ?? $default;
    }

    public static function getInt(string $key, int $default): int
    {
        return (int) self::get($key, $default);
    }

    public static function getBool(string $key, bool $default): bool
    {
        $value = self::get($key, $default ? '1' : '0');
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /** Upsert a setting (Admin use, M6). Logs the change in the activity log. */
    public static function set(string $key, string $value, ?string $group = null, ?int $actorId = null): void
    {
        Database::execute(
            'INSERT INTO settings (`key`, `value`, `group`) VALUES (:k, :v, :g)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), `group` = VALUES(`group`)',
            ['k' => $key, 'v' => $value, 'g' => $group]
        );
        self::$cache[$key] = $value;
        if ($actorId !== null) {
            Activity::log($actorId, 'settings.update', 'setting', null, $key . ' = ' . $value);
        }
    }

    public static function all(): array
    {
        if (self::$cache === null) {
            self::loadAll();
        }
        return self::$cache;
    }

    public static function clearCache(): void
    {
        self::$cache = null;
    }

    private static function loadAll(): void
    {
        self::$cache = [];
        try {
            foreach (Database::fetchAll('SELECT `key`, `value` FROM settings') as $row) {
                self::$cache[$row['key']] = $row['value'];
            }
        } catch (Throwable) {
            // Table not installed yet (fresh install before import) — callers
            // fall back to their $default. Never crash the boot on settings.
            self::$cache = [];
        }
    }
}
