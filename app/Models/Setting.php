<?php
/**
 * Meme Studio — Setting model (M1). Thin PDO access to the settings table.
 * Typed/grouped access lives in Settings + SettingsService; this model is
 * the row-level read/write used by the Admin settings screens (M6).
 */
declare(strict_types=1);

class Setting
{
    public function find(string $key): ?array
    {
        return Database::fetchOne('SELECT * FROM settings WHERE `key` = :k', ['k' => $key]);
    }

    public function all(?string $group = null): array
    {
        if ($group === null) {
            return Database::fetchAll('SELECT * FROM settings ORDER BY `group` ASC, `key` ASC');
        }
        return Database::fetchAll(
            'SELECT * FROM settings WHERE `group` = :g ORDER BY `key` ASC',
            ['g' => $group]
        );
    }

    public function upsert(string $key, string $value, ?string $group = null): void
    {
        Settings::set($key, $value, $group);
    }
}
