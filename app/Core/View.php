<?php
/**
 * Meme Studio — View (M1). Renders a view inside a layout (shop / admin /
 * public). View files receive $data as extracted variables plus $user,
 * $flashes and $csrf helpers via Helpers.php. All output in views must use
 * esc() / t() — never raw user data.
 */
declare(strict_types=1);

class View
{
    /**
     * Render $view (e.g. 'auth/login') inside $layout (shop|admin|public).
     * Terminates the request (layouts print the full page).
     */
    public static function render(string $view, array $data = [], string $layout = 'shop'): void
    {
        $viewFile = BASE_PATH . '/app/Views/' . $view . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException('View not found: ' . $view);
        }
        $layoutFile = BASE_PATH . '/app/Views/layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            throw new RuntimeException('Layout not found: ' . $layout);
        }
        $data['user'] = Auth::user();
        $data['flashes'] = flashes();
        $data['view'] = $view;
        $data['viewFile'] = $viewFile;
        extract($data, EXTR_SKIP);
        // $view, $viewFile, $user, $flashes are now available inside the layout.
        require $layoutFile;
        exit;
    }

    /** Render a view fragment to a string (e.g. for email HTML). No layout. */
    public static function partial(string $view, array $data = []): string
    {
        $viewFile = BASE_PATH . '/app/Views/' . $view . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException('View not found: ' . $view);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $viewFile;
        return (string) ob_get_clean();
    }
}
