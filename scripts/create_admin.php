<?php
/**
 * Meme Studio — create_admin.php (M1, CLI only).
 * Creates the Super Admin account. NEVER a default password in code or seed:
 * the password comes from argv input (or an interactive prompt) and is
 * hashed with password_hash() before storage.
 *
 * Usage (from the project root, XAMPP shell):
 *   php scripts/create_admin.php "Admin Name" admin@example.com 01XXXXXXXXX
 *   -> you will be prompted for the password (input hidden when possible).
 *   php scripts/create_admin.php "Admin Name" admin@example.com 01XXXXXXXXX "S3cretPass!"
 *   -> password from argv (visible in shell history — prefer the prompt).
 */
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script is CLI-only.\n");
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

$name = $argv[1] ?? null;
$email = $argv[2] ?? null;
$mobile = $argv[3] ?? null;
$password = $argv[4] ?? null;

if ($name === null || $email === null || $mobile === null) {
    fwrite(STDERR, "Usage: php scripts/create_admin.php \"Admin Name\" admin@example.com 01XXXXXXXXX [password]\n");
    exit(1);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Error: invalid email address.\n");
    exit(1);
}
if ($password === null || $password === '') {
    fwrite(STDOUT, "Password (min 8 characters): ");
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        $password = trim((string) fgets(STDIN)); // Windows: no hidden input; type carefully.
    } else {
        shell_exec('stty -echo');
        $password = trim((string) fgets(STDIN));
        shell_exec('stty echo');
        fwrite(STDOUT, "\n");
    }
}
if (strlen($password) < 8) {
    fwrite(STDERR, "Error: password must be at least 8 characters.\n");
    exit(1);
}

try {
    Database::connect($config);
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: database connection failed: ' . $e->getMessage() . "\n");
    exit(1);
}

$userModel = new User();
if ($userModel->emailExists($email)) {
    fwrite(STDERR, "Error: a user with this email already exists.\n");
    exit(1);
}
$roleId = $userModel->roleIdByName('super_admin');
if ($roleId === null) {
    fwrite(STDERR, "Error: role 'super_admin' not found. Import database/seed.sql first.\n");
    exit(1);
}

$userId = $userModel->create([
    'shop_id' => null,
    'role_id' => $roleId,
    'name' => $name,
    'mobile' => $mobile,
    'email' => $email,
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    'status' => 'active',
    'theme_preference' => 'system',
    'language' => 'en',
]);
Activity::log($userId, 'admin.create', 'user', $userId, 'Super Admin created via CLI');
fwrite(STDOUT, "Super Admin created: {$name} <{$email}> (id {$userId}). Sign in at " . url('login') . "\n");
