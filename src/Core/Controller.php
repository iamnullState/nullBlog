<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    /**
     * Render a themed frontend view inside the active theme's layout.
     *
     * @param array<string, mixed> $data
     */
    protected function render(string $view, array $data = [], ?string $layout = 'layouts/main'): void
    {
        View::render($view, $data, $layout, true);
    }

    /**
     * Render a static backend/admin view (unaffected by frontend themes).
     *
     * @param array<string, mixed> $data
     */
    protected function renderAdmin(string $view, array $data = [], ?string $layout = 'admin/layout'): void
    {
        View::renderAdmin($view, $data, $layout);
    }

    /**
     * Render a 404 Not Found page.
     */
    protected function notFound(string $message = 'The requested page could not be found.'): void
    {
        http_response_code(404);
        View::render('errors/404', [
            'title'   => '404 Not Found',
            'message' => $message,
        ]);
    }

    /**
     * Render a 404 Not Found page inside the static admin layout.
     */
    protected function notFoundAdmin(string $message = 'The requested resource could not be found.'): void
    {
        http_response_code(404);
        View::renderAdmin('errors/404', [
            'title'   => '404 Not Found',
            'message' => $message,
        ]);
    }

    /**
     * Require an authenticated admin session; redirect to /admin/login if unauthenticated.
     */
    protected function requireAdmin(): bool
    {
        if (!Auth::check()) {
            $this->redirect('/admin/login');
            return false;
        }

        return true;
    }

    /**
     * Send an HTTP redirect response.
     */
    protected function redirect(string $path, int $status = 302): void
    {
        http_response_code($status);
        header('Location: ' . $path);
    }
}
