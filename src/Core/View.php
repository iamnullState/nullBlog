<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class View
{
    /**
     * Render a frontend (or static) view template, optionally wrapped in a layout.
     *
     * @param string               $template View path relative to views root (without .php)
     * @param array<string, mixed> $data     Variables exposed to the view and layout
     * @param string|null          $layout   Layout path, or null for no layout
     * @param bool                 $themed   When true, checks active theme overrides first
     */
    public static function render(
        string $template,
        array $data = [],
        ?string $layout = 'layouts/main',
        bool $themed = true
    ): void {
        $content = self::capture($template, $data, $themed);

        if ($layout === null) {
            echo $content;
            return;
        }

        $data['content'] = $content;
        echo self::capture($layout, $data, $themed);
    }

    /**
     * Render a backend/admin view using the static admin UI (never overridden by frontend themes).
     *
     * @param array<string, mixed> $data
     */
    public static function renderAdmin(string $template, array $data = [], ?string $layout = 'admin/layout'): void
    {
        self::render($template, $data, $layout, false);
    }

    /**
     * Render a plugin view located inside plugins/<slug>/views/, wrapped in a frontend or admin layout.
     *
     * @param array<string, mixed> $data
     */
    public static function renderPlugin(
        string $pluginSlug,
        string $template,
        array $data = [],
        ?string $layout = 'layouts/main',
        bool $themed = true
    ): void {
        if (!preg_match('/^[a-z0-9-]+$/', $pluginSlug)) {
            throw new RuntimeException('Invalid plugin slug.');
        }

        $clean = ltrim($template, '/');
        if ($clean === '' || str_contains($clean, '..') || str_contains($clean, "\0")) {
            throw new RuntimeException('Invalid plugin view template path.');
        }

        $pluginViewRoot = realpath(PLUGIN_PATH . '/' . $pluginSlug . '/views');
        $file = $pluginViewRoot !== false ? realpath($pluginViewRoot . '/' . $clean . '.php') : false;

        if ($file === false || $pluginViewRoot === false || !str_starts_with($file, $pluginViewRoot . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException("Plugin view template not found: {$pluginSlug}/{$template}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = (string) ob_get_clean();

        if ($layout === null) {
            echo $content;
            return;
        }

        $data['content'] = $content;
        echo self::capture($layout, $data, $themed);
    }

    /**
     * Include a reusable partial template inside a view or layout.
     *
     * @param array<string, mixed> $data
     */
    public static function partial(string $template, array $data = [], bool $themed = true): void
    {
        echo self::capture($template, $data, $themed);
    }

    /**
     * Escape output safely for HTML.
     */
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Resolve and render a template file into a string buffer.
     *
     * @param array<string, mixed> $data
     */
    private static function capture(string $template, array $data, bool $themed): string
    {
        $clean = ltrim($template, '/');
        if ($clean === '' || str_contains($clean, '..') || str_contains($clean, "\0")) {
            throw new RuntimeException('Invalid view template path.');
        }

        $candidate = $themed
            ? Theme::resolveView($clean)
            : VIEW_PATH . '/' . $clean . '.php';

        $file = realpath($candidate);
        $viewRoot = realpath(VIEW_PATH);
        $themeRoot = realpath(THEME_PATH);

        $inViewRoot = $file !== false && $viewRoot !== false && str_starts_with($file, $viewRoot . DIRECTORY_SEPARATOR);
        $inThemeRoot = $themed && $file !== false && $themeRoot !== false && str_starts_with($file, $themeRoot . DIRECTORY_SEPARATOR);

        if ($file === false || (!$inViewRoot && !$inThemeRoot)) {
            throw new RuntimeException("View template not found: {$template}");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}
