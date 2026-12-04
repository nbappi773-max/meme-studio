<?php
/**
 * Meme Studio — global helpers (M1). i18n t(), esc(), CSRF, redirect(),
 * icon(), money in taka (৳). Every shop-panel string goes through t().
 * PRD §6, §7.7, §16.1, §16.2; ARCHITECTURE.md §4.
 */
declare(strict_types=1);

/** Read a dotted config value, e.g. config('db.host'). */
function config(string $key, mixed $default = null): mixed
{
    $cfg = $GLOBALS['config'] ?? [];
    $parts = explode('.', $key);
    $value = $cfg;
    foreach ($parts as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/**
 * Absolute URL for a route, e.g. url('login') => SITE_URL/login.
 * Pretty URLs (root .htaccess forwards into public/, public/.htaccess
 * turns the path back into ?route= for the Router), so this works at a
 * domain root and in a subdirectory with no code changes. $query appends
 * a normal query string, e.g. url('reset-password', ['token' => $t]).
 * Every link, form action, redirect and AJAX URL in the app goes through
 * here (or a data-* attribute filled by it) — never hard-code /meme/,
 * localhost or production URLs.
 */
function url(string $route = '', array $query = []): string
{
    $base = rtrim((string) config('app.url', ''), '/');
    $path = ltrim($route, '/');
    $url = $path === '' ? $base . '/' : $base . '/' . $path;
    return $query === [] ? $url : $url . '?' . http_build_query($query);
}

/**
 * Public asset URL, e.g. asset('css/app.css') => SITE_URL/assets/css/app.css.
 * Served from public/assets (root .htaccess forwards /assets/* into public/).
 */
function asset(string $path): string
{
    return rtrim((string) config('app.url', ''), '/') . '/assets/' . ltrim($path, '/');
}

/** HTML-escape for output. */
function esc(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Current locale: session/user preference, default bn (PRD D6). */
function current_locale(): string
{
    $locale = $_SESSION['locale'] ?? Auth::user()['language'] ?? config('app.locale', 'bn');
    return in_array($locale, ['bn', 'en'], true) ? $locale : 'bn';
}

/**
 * Translate a key. Falls back to the key itself when missing (never a blank
 * string), and to English when the Bangla file lacks the key.
 * Placeholders: t('trial.remaining', ['days' => 3]).
 */
function t(string $key, array $replace = []): string
{
    static $strings = [];
    $locale = current_locale();
    if (!isset($strings[$locale])) {
        $file = BASE_PATH . '/lang/' . $locale . '.php';
        $strings[$locale] = is_file($file) ? require $file : [];
        if ($locale !== 'en' && !isset($strings['en'])) {
            $enFile = BASE_PATH . '/lang/en.php';
            $strings['en'] = is_file($enFile) ? require $enFile : [];
        }
    }
    $text = $strings[$locale][$key] ?? $strings['en'][$key] ?? $key;
    foreach ($replace as $name => $value) {
        $text = str_replace(':' . $name, (string) $value, $text);
    }
    return $text;
}

/** CSRF token (per session, rotated on login). */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Verify a submitted CSRF token. Returns false (never throws) on mismatch. */
function verify_csrf(?string $token): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if ($sessionToken === '' || $token === null || $token === '') {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

/** Hidden CSRF field for forms. */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . esc(csrf_token()) . '">';
}

/** Redirect and stop. */
function redirect(string $route = '', array $query = []): never
{
    header('Location: ' . url($route, $query));
    exit;
}

/** Flash message for the next request. $type: success|error|warning|info. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Read-and-clear flash messages. */
function flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

/** Keep old form input across a validation redirect. */
function old(string $key, string $default = ''): string
{
    return esc($_SESSION['old_input'][$key] ?? $default);
}

function keep_old_input(array $input): void
{
    $_SESSION['old_input'] = $input;
}

function clear_old_input(): void
{
    unset($_SESSION['old_input']);
}

/**
 * Render an icon from the two allowed libraries (FR-ICON-01–05).
 * Lucide (primary): icon('lucide', 'settings') -> <i data-lucide="settings">
 * Font Awesome (brand/solid): icon('fa', 'fa-brands fa-x-twitter')
 * Size is one of the shared scale 16/20/24 (FR-ICON-04). Icons inherit the
 * current theme colour — never a hard-coded colour.
 */
function icon(string $library, string $name, int $size = 20, string $label = ''): string
{
    $size = in_array($size, [16, 20, 24], true) ? $size : 20;
    $labelAttr = $label !== '' ? ' aria-label="' . esc($label) . '" title="' . esc($label) . '"' : ' aria-hidden="true"';
    $style = 'width:' . $size . 'px;height:' . $size . 'px;';
    if ($library === 'lucide') {
        return '<i data-lucide="' . esc($name) . '" style="' . $style . '"' . $labelAttr . '></i>';
    }
    // Font Awesome: $name is the full class list, e.g. "fa-solid fa-gear".
    return '<i class="' . esc($name) . '" style="font-size:' . $size . 'px;"' . $labelAttr . '></i>';
}

/** Format an amount in taka (৳). Currency comes from settings, never hard-coded. */
function money(mixed $amount): string
{
    $currency = Settings::get('currency', '৳');
    return $currency . number_format((float) $amount, 2);
}

/** Format a date/time in the app timezone for display. */
function format_date(?string $datetime, string $format = 'd M Y, h:i A'): string
{
    if ($datetime === null || $datetime === '') {
        return '—';
    }
    try {
        $dt = new DateTimeImmutable($datetime, new DateTimeZone('UTC'));
        return $dt->setTimezone(new DateTimeZone((string) config('app.timezone', 'Asia/Dhaka')))->format($format);
    } catch (Exception) {
        return esc($datetime);
    }
}
