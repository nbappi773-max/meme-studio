<?php
/**
 * Meme Studio — config loader (M1).
 * Loads environment variables from .env (project root) and returns the
 * application config array. NO secrets are hard-coded here: every secret
 * comes from .env (see .env.example). FR-CFG-01 / PRD §11, §13.
 *
 * Usage (public/index.php):
 *   $config = require BASE_PATH . '/config/config.php';
 *   $GLOBALS['config'] = $config;
 */
declare(strict_types=1);

function meme_load_env(string $path): void
{
    if (!is_file($path) || !is_readable($path)) {
        return;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($line, 0, $pos));
        $value = trim(substr($line, $pos + 1));
        if (strlen($value) >= 2 && $value[0] === '"' && $value[strlen($value) - 1] === '"') {
            $value = stripcslashes(substr($value, 1, -1));
        } elseif (strlen($value) >= 2 && $value[0] === "'" && $value[strlen($value) - 1] === "'") {
            $value = substr($value, 1, -1);
        }
        if (!array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
        }
        if (getenv($key) === false) {
            putenv($key . '=' . $value);
        }
    }
}

function meme_env(string $key, mixed $default = null): mixed
{
    $value = $_ENV[$key] ?? getenv($key);
    if ($value === false || $value === null || $value === '') {
        return $default;
    }
    return $value;
}

meme_load_env(dirname(__DIR__) . '/.env');

$appDebug = filter_var(meme_env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);

return [
    'app' => [
        'name'     => meme_env('APP_NAME', 'Meme Studio'),
        // Public (browser) URL of the site — SITE_URL is canonical; APP_URL
        // is still accepted as a legacy fallback. Examples:
        //   SITE_URL=http://localhost/meme
        //   SITE_URL=https://example.com
        //   SITE_URL=https://example.com/meme
        // url() / asset() build every browser-facing link from this one
        // value, so local, root and subdirectory installs need no code
        // changes. Filesystem paths NEVER come from this — use APP_ROOT.
        'url'      => rtrim((string) meme_env('SITE_URL', meme_env('APP_URL', 'http://localhost/meme')), '/'),
        'env'      => meme_env('APP_ENV', 'local'),
        'debug'    => $appDebug,
        'timezone' => meme_env('APP_TIMEZONE', 'Asia/Dhaka'),
        'locale'   => meme_env('APP_LOCALE', 'bn'),
    ],
    'db' => [
        'host'     => meme_env('DB_HOST', '127.0.0.1'),
        'port'     => (int) meme_env('DB_PORT', 3306),
        'database' => meme_env('DB_DATABASE', 'meme_studio'),
        'username' => meme_env('DB_USERNAME', 'root'),
        'password' => (string) meme_env('DB_PASSWORD', ''),
        'charset'  => meme_env('DB_CHARSET', 'utf8mb4'),
        'collation' => meme_env('DB_COLLATION', 'utf8mb4_unicode_ci'),
    ],
    'session' => [
        'name'     => meme_env('SESSION_NAME', 'MEME_STUDIO_SESSION'),
        'lifetime' => (int) meme_env('SESSION_LIFETIME', 7200), // seconds (2h)
        'secure'   => filter_var(meme_env('SESSION_SECURE_COOKIE', 'false'), FILTER_VALIDATE_BOOLEAN),
        'httponly' => true,
        'samesite' => meme_env('SESSION_SAMESITE', 'Lax'),
    ],
    'mail' => [
        // SMTP password lives ONLY in .env (MAIL_PASSWORD). FR-MAIL-01.
        'host'       => meme_env('MAIL_HOST', ''),
        'port'       => (int) meme_env('MAIL_PORT', 587),
        'encryption' => meme_env('MAIL_ENCRYPTION', 'tls'), // tls | ssl | ''
        'username'   => meme_env('MAIL_USERNAME', ''),
        'password'   => (string) meme_env('MAIL_PASSWORD', ''),
        'from_address' => meme_env('MAIL_FROM_ADDRESS', ''),
        'from_name'  => meme_env('MAIL_FROM_NAME', 'Meme Studio'),
    ],
    'uploads' => [
        'max_image_mb' => (int) meme_env('UPLOAD_MAX_IMAGE_MB', 10),
        'max_pdf_mb'   => (int) meme_env('UPLOAD_MAX_PDF_MB', 25),
        'max_pdf_pages' => (int) meme_env('UPLOAD_MAX_PDF_PAGES', 200),
        'max_bulk_files' => (int) meme_env('UPLOAD_MAX_BULK_FILES', 50),
        'storage_path' => meme_env('UPLOAD_STORAGE_PATH', dirname(__DIR__) . '/storage/uploads'),
    ],
    'security' => [
        'remember_days' => (int) meme_env('REMEMBER_DAYS', 30),
    ],
];
