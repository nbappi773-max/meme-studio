<?php
/**
 * Meme Studio — Tool model (M1). Thin PDO access to the tools registry
 * (PRD §9.2). Business rules (publishedForPlan, locked display) live in
 * ToolsRegistry; this model only reads/writes rows.
 */
declare(strict_types=1);

class Tool
{
    public function find(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM tools WHERE id = :id', ['id' => $id]);
    }

    public function findByKey(string $key): ?array
    {
        return Database::fetchOne('SELECT * FROM tools WHERE `key` = :k', ['k' => $key]);
    }

    public function all(): array
    {
        return Database::fetchAll('SELECT * FROM tools ORDER BY display_order ASC, id ASC');
    }

    public function update(int $id, array $fields): void
    {
        // M7: link_open_mode added (migration 006 added the column; M6's
        // ToolController worked around its absence here with direct SQL —
        // that workaround still works, but is no longer needed).
        $allowed = ['name_en', 'name_bn', 'description_en', 'description_bn', 'icon_library', 'icon_name', 'route', 'type', 'link_url', 'link_open_mode', 'display_order', 'published', 'plans', 'trial_available'];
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
        Database::execute('UPDATE tools SET ' . implode(', ', $sets) . ' WHERE id = :id', $params);
    }
}
