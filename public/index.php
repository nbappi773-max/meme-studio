<?php
/**
 * Meme Studio — front controller (M1). WEB ROOT. Since M8 the project root
 * also serves the app (root .htaccess forwards into public/), so no
 * DocumentRoot change is needed: http://localhost/meme/ works as-is.
 * Session (secure flags, regenerate on login — see Auth::login), config,
 * remember-me restore, route loading, dispatch with guest/auth + RBAC +
 * lock enforcement (Router). Maintenance mode: Admin setting (M6 screen).
 */
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

$config = require BASE_PATH . '/config/config.php';
$GLOBALS['config'] = $config;

// --- Public URL + filesystem root (M8) ---
// APP_ROOT is the server filesystem root — every file operation uses it,
// never SITE_URL. BASE_PATH is kept as an alias (existing code uses it).
define('APP_ROOT', BASE_PATH);
// SITE_URL is the browser/public URL, from .env SITE_URL (APP_URL still
// accepted as fallback, then http://localhost/meme). config('app.url')
// holds the same value; url() / asset() build all links from it.
define('SITE_URL', rtrim((string) ($config['app']['url'] ?? 'http://localhost/meme'), '/'));

date_default_timezone_set((string) ($config['app']['timezone'] ?? 'Asia/Dhaka'));

// --- Session (secure flags; FR-SHOP-02, §17 security) ---
$sessionCfg = $config['session'];
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name($sessionCfg['name']);
session_set_cookie_params([
    'lifetime' => 0, // browser session; remember-me cookie is separate (30d)
    'path' => '/',
    'domain' => '',
    'secure' => $isHttps && (bool) $sessionCfg['secure'],
    'httponly' => true,
    'samesite' => $sessionCfg['samesite'],
]);
session_start();

// --- Autoloader: Core, Services, Models, Controllers (plain classes) ---
// M7: recurses into subdirectories (app/Controllers/Shop/, Shop/Tools/,
// Admin/) and caches the class->file map per request, so M2–M6 controllers
// load without their require_once workarounds. The require_once lines in
// the route files are kept and still work (require_once is idempotent).
// Class names are unique across the tree (M7 renamed the two Admin classes
// that collided with Shop names), so a basename map is unambiguous.
spl_autoload_register(function (string $class): void {
    static $map = null;
    if ($map === null) {
        $map = [];
        $roots = ['app/Core', 'app/Services', 'app/Models', 'app/Controllers'];
        foreach ($roots as $root) {
            $dir = BASE_PATH . '/' . $root;
            if (!is_dir($dir)) {
                continue;
            }
            $it = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
            );
            foreach ($it as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $map[$file->getBasename('.php')] = $file->getPathname();
                }
            }
        }
    }
    $short = basename(str_replace('\\', '/', $class));
    if (isset($map[$short])) {
        require_once $map[$short];
    }
});

require_once BASE_PATH . '/app/Core/Helpers.php';

// --- Error handling: never leak stack traces / debug output in production ---
if (!(bool) $config['app']['debug']) {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
    set_exception_handler(function (Throwable $e): void {
        error_log('Meme Studio exception: ' . $e->getMessage());
        http_response_code(500);
        echo '<h1>Something went wrong.</h1><p>Please try again.</p>';
        exit;
    });
}

try {
    Database::connect($config);
} catch (Throwable $e) {
    error_log('Meme Studio DB connect failed: ' . $e->getMessage());
    http_response_code(500);
    echo '<h1>Database connection failed.</h1><p>Check .env (DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD) and that schema.sql was imported.</p>';
    exit;
}

// --- Remember-me restore (before routing, FR-SHOP-02) ---
Auth::loginFromRememberCookie();

// --- Maintenance mode (Admin setting; super admin still gets in) ---
if (Settings::getBool('maintenance_mode', false)) {
    $u = Auth::user();
    if ($u === null || !Auth::isSuperAdmin($u)) {
        http_response_code(503);
        echo '<h1>Maintenance</h1><p>Meme Studio is under maintenance. Please come back shortly.</p>';
        exit;
    }
}

// --- Routing ---
$router = new Router();
require BASE_PATH . '/app/routes/core.php';
// M2–M7 route files are required here when they exist (added by their milestone):
foreach (['shop_core', 'tools_core', 'tools_media', 'billing', 'admin', 'landing'] as $routeFile) {
    $file = BASE_PATH . '/app/routes/' . $routeFile . '.php';
    if (is_file($file)) {
        require $file;
    }
}

$route = trim((string) ($_GET['route'] ?? ''), '/');
// Pretty URL support: /shop/dashboard arrives here as route=shop/dashboard
// via .htaccess; direct ?route= works identically.
if ($route === '' && Auth::check()) {
    redirect(Auth::homeRoute());
}
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $route);
