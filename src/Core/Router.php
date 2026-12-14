<?php

declare(strict_types=1);

namespace App\Core;

class Router
{
    private const ALLOWED_METHODS = ['GET', 'HEAD', 'POST'];

    /**
     * Registered routes grouped by HTTP method.
     *
     * @var array<string, array<int, array{pattern: string, handler: array{0: class-string, 1: string}|callable}>>
     */
    private array $routes = [];

    /**
     * Register a GET route.
     *
     * @param array{0: class-string, 1: string}|callable $handler
     */
    public function get(string $path, array|callable $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    /**
     * Register a POST route.
     *
     * @param array{0: class-string, 1: string}|callable $handler
     */
    public function post(string $path, array|callable $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    /**
     * Normalize and store a route definition.
     *
     * Supports dynamic parameters like /posts/{slug}.
     *
     * @param array{0: class-string, 1: string}|callable $handler
     */
    private function addRoute(string $method, string $path, array|callable $handler): void
    {
        $normalized = $this->normalizePath($path);

        // Convert {param} placeholders into named regex capture groups
        $pattern = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $normalized);
        $pattern = '#^' . $pattern . '$#';

        $this->routes[strtoupper($method)][] = [
            'pattern' => $pattern,
            'handler' => $handler,
        ];
    }

    /**
     * Match the current request and invoke its controller action.
     */
    public function dispatch(string $method, string $requestUri): void
    {
        $method = strtoupper($method);
        $path = parse_url($requestUri, PHP_URL_PATH);
        $path = $this->normalizePath(is_string($path) ? $path : '/');
        $isAdminRoute = ($path === '/admin' || str_starts_with($path, '/admin/'));
        $isInstallRoute = ($path === '/install');

        // Send OWASP security headers (disable caching on admin and install routes)
        Security::sendHeaders($isAdminRoute || $isInstallRoute);

        // Reject unsupported HTTP methods (OWASP-CM-001)
        if (!in_array($method, self::ALLOWED_METHODS, true)) {
            http_response_code(405);
            if (!headers_sent()) {
                header('Allow: GET, HEAD, POST');
            }
            View::render('errors/403', [
                'title'   => '405 Method Not Allowed',
                'message' => 'HTTP method not allowed.',
            ], 'layouts/main', !$isAdminRoute);
            return;
        }

        // Enforce CSRF verification on all state-changing POST requests
        if ($method === 'POST' && !Security::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $errorLayout = $isAdminRoute ? (Auth::check() ? 'admin/layout' : 'auth/layout') : 'layouts/main';
            View::render('errors/403', [
                'title'   => '403 Forbidden',
                'message' => 'Invalid or missing CSRF token.',
            ], $errorLayout, !$isAdminRoute);
            return;
        }

        $lookupMethod = $method === 'HEAD' ? 'GET' : $method;

        foreach ($this->routes[$lookupMethod] ?? [] as $route) {
            if (!preg_match($route['pattern'], $path, $matches)) {
                continue;
            }

            // Keep only named route parameters
            $params = array_filter(
                $matches,
                static fn(int|string $key): bool => is_string($key),
                ARRAY_FILTER_USE_KEY
            );

            $handler = $route['handler'];

            if (is_array($handler)) {
                [$controllerClass, $action] = $handler;
                $controller = new $controllerClass();
                $controller->$action(...$params);
                return;
            }

            $handler(...$params);
            return;
        }

        // No route matched -> 404
        http_response_code(404);
        $notFoundLayout = $isAdminRoute ? (Auth::check() ? 'admin/layout' : 'auth/layout') : 'layouts/main';
        View::render('errors/404', [
            'title' => '404 Not Found',
            'path'  => $path,
        ], $notFoundLayout, !$isAdminRoute);
    }

    private function normalizePath(string $path): string
    {
        $trimmed = '/' . trim($path, '/');
        return $trimmed === '' ? '/' : $trimmed;
    }
}
