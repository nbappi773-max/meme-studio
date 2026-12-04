<?php
/**
 * Meme Studio — install.php (M1, CLI only). Checks the XAMPP install before
 * first use: PHP version + extensions, .env presence, DB connection, and
 * whether schema.sql / seed.sql have been imported. It does NOT import SQL
 * itself (phpMyAdmin / mysql CLI is the documented path in README.md) and
 * it never writes secrets.
 *
 * Usage (from the project root):
 *   php scripts/install.php
 */
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script is CLI-only.\n");
}

$ok = true;
$fail = static function (string $msg) use (&$ok): void {
    $ok = false;
    fwrite(STDOUT, "[FAIL] $msg\n");
};
$pass = static function (string $msg): void {
    fwrite(STDOUT, "[ OK ] $msg\n");
};

if (version_compare(PHP_VERSION, '8.1.0', '>=')) {
    $pass('PHP ' . PHP_VERSION . ' (>= 8.1)');
} else {
    $fail('PHP ' . PHP_VERSION . ' — need PHP >= 8.1');
}
foreach (['pdo', 'pdo_mysql', 'mbstring', 'gd', 'zip'] as $ext) {
    if (extension_loaded($ext)) {
        $pass("extension $ext loaded");
    } else {
        $fail("extension $ext missing — enable it in php.ini");
    }
}
if (is_file(BASE_PATH . '/.env')) {
    $pass('.env exists');
} else {
    $fail('.env missing — copy .env.example to .env and fill in DB + SMTP values');
}
if (is_dir(BASE_PATH . '/storage/uploads')) {
    $pass('storage/uploads exists');
    if (!is_writable(BASE_PATH . '/storage/uploads')) {
        $fail('storage/uploads is not writable by PHP');
    }
} else {
    $fail('storage/uploads missing');
}

$config = require BASE_PATH . '/config/config.php';
$GLOBALS['config'] = $config;

spl_autoload_register(function (string $class): void {
    $class = basename(str_replace('\\', '/', $class));
    foreach (['app/Core', 'app/Services', 'app/Models', 'app/Controllers'] as $dir) {
        $file = BASE_PATH . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});
require_once BASE_PATH . '/app/Core/Helpers.php';

try {
    Database::connect($config);
    $pass('Database connection OK (' . $config['db']['database'] . '@' . $config['db']['host'] . ')');
} catch (Throwable $e) {
    $fail('Database connection failed: ' . $e->getMessage());
    fwrite(STDOUT, $ok ? '' : "Fix .env, then import database/schema.sql + database/seed.sql and re-run.\n");
    exit(1);
}

$checks = [
    'roles' => 'SELECT COUNT(*) AS c FROM roles',
    'permissions' => 'SELECT COUNT(*) AS c FROM permissions',
    'plans' => 'SELECT COUNT(*) AS c FROM plans',
    'payment_methods' => 'SELECT COUNT(*) AS c FROM payment_methods',
    'tools' => 'SELECT COUNT(*) AS c FROM tools',
    'template_categories' => 'SELECT COUNT(*) AS c FROM template_categories',
    'settings' => 'SELECT COUNT(*) AS c FROM settings',
];
foreach ($checks as $table => $sql) {
    try {
        $row = Database::fetchOne($sql);
        $count = (int) ($row['c'] ?? 0);
        if ($count > 0) {
            $pass("$table seeded ($count rows)");
        } else {
            $fail("$table is empty — import database/seed.sql");
        }
    } catch (Throwable $e) {
        $fail("$table missing — import database/schema.sql first (" . $e->getMessage() . ')');
    }
}

$phpmailer = is_file(BASE_PATH . '/vendor/phpmailer/phpmailer/src/PHPMailer.php');
$tcpdf = is_file(BASE_PATH . '/vendor/tecnickcom/tcpdf/tcpdf.php');
fwrite(STDOUT, ($phpmailer ? '[ OK ]' : '[WARN]') . ' PHPMailer ' . ($phpmailer ? 'vendored' : 'absent — run composer install (mail will log, not crash)') . "\n");
fwrite(STDOUT, ($tcpdf ? '[ OK ]' : '[WARN]') . ' TCPDF ' . ($tcpdf ? 'vendored' : 'absent — run composer install (PDF will fall back to browser print)') . "\n");
fwrite(STDOUT, '[WARN] FPDI / PhpWord are composer-only in M1 (not vendored). Run composer install for the M4 PDF/Bijoy tools.' . "\n");

fwrite(STDOUT, $ok ? "\nInstall check PASSED. Create the admin: php scripts/create_admin.php \"Name\" admin@example.com 01XXXXXXXXX\n"
    : "\nInstall check FAILED — fix the [FAIL] items above and re-run.\n");
exit($ok ? 0 : 1);
