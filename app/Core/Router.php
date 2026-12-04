<?php
/**
 * Meme Studio — Router (M1). ?route=shop/dashboard style routing.
 * .htaccess rewrites /shop/dashboard to the same form; both must work.
 * Route options: auth (bool), guest (bool, only for signed-out users),
 * permission (RBAC key), allow_locked (bool — locked shops may still open it).
 */
declare(strict_types=1);

class Router
{
    /** @var array<string, array{handler: mixed, options: array}> */
    private array $routes = [];

    /**
     * @var array<int, array{method: string, parts: array<int, string>, handler: mixed, options: array, pattern: string}>
     * Parameterised routes registered with {param} placeholders, in
     * registration order. Exact routes (above) are always tried first.
     */
    private array $paramRoutes = [];

    public function add(string $method, string $path, mixed $handler, array $options = []): void
    {
        $path = trim($path, '/');
        if (str_contains($path, '{')) {
            $this->paramRoutes[] = [
                'method' => strtoupper($method),
                'parts' => explode('/', $path),
                'handler' => $handler,
                'options' => $options,
                'pattern' => $path,
            ];
            return;
        }
        $this->routes[strtoupper($method) . ' ' . $path] = [
            'handler' => $handler,
            'options' => $options,
        ];
    }

    public function get(string $path, mixed $handler, array $options = []): void
    {
        $this->add('GET', $path, $handler, $options);
    }

    public function post(string $path, mixed $handler, array $options = []): void
    {
        $this->add('POST', $path, $handler, $options);
    }

    /** Dispatch the current request. Never returns on a handled route. */
    public function dispatch(string $method, string $path): void
    {
        $method = strtoupper($method);
        $path = trim($path, '/');
        $key = $method . ' ' . $path;
        $route = $this->routes[$key] ?? null;
        $params = [];

        // Exact match first; only then try {param} patterns (M7). A
        // parameterised route never shadows an exact route, and a segment
        // matches one non-empty path part only (no '/' inside a param).
        if ($route === null) {
            $parts = $path === '' ? [] : explode('/', $path);
            foreach ($this->paramRoutes as $candidate) {
                if ($candidate['method'] !== $method || count($candidate['parts']) !== count($parts)) {
                    continue;
                }
                $matched = [];
                $ok = true;
                foreach ($candidate['parts'] as $i => $segment) {
                    if (str_starts_with($segment, '{') && str_ends_with($segment, '}')) {
                        $name = trim($segment, '{}');
                        if ($name === '' || $parts[$i] === '') {
                            $ok = false;
                            break;
                        }
                        $matched[$name] = $parts[$i];
                    } elseif ($segment !== $parts[$i]) {
                        $ok = false;
                        break;
                    }
                }
                if ($ok) {
                    $route = ['handler' => $candidate['handler'], 'options' => $candidate['options']];
                    $params = $matched;
                    break;
                }
            }
        }

        // A POST to a GET-only route (or vice versa) is a 404, not a 405 leak.
        if ($route === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => t('error.not_found')], 'public');
            exit;
        }

        // Matched {param} values are exposed as $_GET (controllers already
        // read ids from $_GET['id'], so existing handlers work unchanged).
        foreach ($params as $name => $value) {
            if (!isset($_GET[$name])) {
                $_GET[$name] = $value;
            }
            $_REQUEST[$name] = $value;
        }

        $options = $route['options'];
        $user = Auth::user();

        if (!empty($options['guest']) && $user !== null) {
            redirect(Auth::homeRoute());
        }
        if (!empty($options['auth']) && $user === null) {
            flash('warning', t('auth.login_required'));
            redirect('login');
        }
        if ($user !== null) {
            // Banned / suspended accounts cannot use any auth route (FR-ADMIN-02).
            if (in_array($user['status'], ['banned', 'suspended'], true)) {
                Auth::logout();
                flash('error', t('auth.account_blocked'));
                redirect('login');
            }
            // Locked shops (trial/subscription expired): read-only views only.
            if (empty($options['allow_locked']) && TrialGuard::isLocked($user)) {
                flash('warning', t('trial.locked_message'));
                redirect('locked');
            }
            // Server-side RBAC on every action, not just menu hiding (FR-RBAC-01).
            if (!empty($options['permission']) && !RBAC::can($options['permission'], $user)) {
                http_response_code(403);
                View::render('errors/403', ['title' => t('error.forbidden')], Auth::isSuperAdmin($user) ? 'admin' : 'shop');
                exit;
            }
        }

        $handler = $route['handler'];
        if (is_array($handler) && count($handler) === 2 && is_string($handler[0])) {
            $controller = new $handler[0]();
            $controller->{$handler[1]}();
            return;
        }
        if (is_callable($handler)) {
            $handler();
            return;
        }
        throw new RuntimeException('Invalid route handler for ' . $path);
    }
}
