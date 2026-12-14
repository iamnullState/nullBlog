<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class Theme
{
    private const COOKIE_NAME = 'nullblog_theme';

    private static ?string $activeSlug = null;

    /**
     * Discover all valid themes in the themes/ directory.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function available(): array
    {
        $themes = [];
        $pattern = THEME_PATH . '/*/theme.php';

        foreach (glob($pattern) ?: [] as $manifestFile) {
            $slug = basename(dirname($manifestFile));
            $meta = require $manifestFile;

            if (!is_array($meta)) {
                continue;
            }

            $themes[$slug] = array_merge([
                'slug'        => $slug,
                'name'        => ucfirst($slug),
                'description' => '',
                'author'      => '',
                'version'     => '1.0.0',
            ], $meta, ['slug' => $slug]);
        }

        ksort($themes);

        return $themes;
    }

    /**
     * Check if a theme slug exists.
     */
    public static function exists(string $slug): bool
    {
        if (!preg_match('/^[a-z0-9_-]+$/i', $slug)) {
            return false;
        }

        return is_file(THEME_PATH . '/' . $slug . '/theme.php');
    }

    /**
     * Get the currently active frontend theme slug.
     *
     * Precedence: visitor cookie override -> site setting -> APP_THEME env -> 'default'.
     */
    public static function active(): string
    {
        if (self::$activeSlug !== null) {
            return self::$activeSlug;
        }

        $cookieTheme = $_COOKIE[self::COOKIE_NAME] ?? null;
        if (is_string($cookieTheme) && self::exists($cookieTheme)) {
            return self::$activeSlug = $cookieTheme;
        }

        $siteTheme = self::siteTheme();
        if (self::exists($siteTheme)) {
            return self::$activeSlug = $siteTheme;
        }

        return self::$activeSlug = 'default';
    }

    /**
     * Get the site-wide default theme configured in storage/settings.json or .env.
     */
    public static function siteTheme(): string
    {
        $settings = self::readSettings();
        $saved = $settings['theme'] ?? null;

        if (is_string($saved) && self::exists($saved)) {
            return $saved;
        }

        $envTheme = (string) env('APP_THEME', 'default');

        return self::exists($envTheme) ? $envTheme : 'default';
    }

    /**
     * Persist the site-wide frontend theme (used by the Admin panel).
     */
    public static function setSiteTheme(string $slug): void
    {
        if (!self::exists($slug)) {
            throw new RuntimeException("Theme not found: {$slug}");
        }

        $settings = self::readSettings();
        $settings['theme'] = $slug;
        self::writeSettings($settings);

        self::$activeSlug = $slug;
    }

    /**
     * Set or clear a visitor's personal frontend theme override via cookie.
     */
    public static function setVisitorTheme(?string $slug): void
    {
        if ($slug === null || $slug === '') {
            if (!headers_sent()) {
                setcookie(self::COOKIE_NAME, '', [
                    'expires'  => time() - 3600,
                    'path'     => '/',
                    'secure'   => Security::isHttps(),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }
            unset($_COOKIE[self::COOKIE_NAME]);
            self::$activeSlug = null;
            return;
        }

        if (!self::exists($slug)) {
            throw new RuntimeException("Theme not found: {$slug}");
        }

        if (!headers_sent()) {
            setcookie(self::COOKIE_NAME, $slug, [
                'expires'  => time() + (86400 * 30),
                'path'     => '/',
                'secure'   => Security::isHttps(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        $_COOKIE[self::COOKIE_NAME] = $slug;
        self::$activeSlug = $slug;
    }

    /**
     * Return metadata for the active theme.
     *
     * @return array<string, mixed>
     */
    public static function meta(?string $slug = null): array
    {
        $slug ??= self::active();
        $all = self::available();

        return $all[$slug] ?? [
            'slug'        => $slug,
            'name'        => ucfirst($slug),
            'description' => '',
            'author'      => '',
            'version'     => '1.0.0',
        ];
    }

    /**
     * Resolve a template file path: active theme override first, then base src/View.
     */
    public static function resolveView(string $template): string
    {
        $clean = ltrim($template, '/');
        if ($clean === '' || str_contains($clean, '..') || str_contains($clean, "\0")) {
            throw new RuntimeException('Invalid view template path.');
        }

        $themeBase = realpath(THEME_PATH . '/' . self::active() . '/views');
        $themeFile = $themeBase !== false ? realpath($themeBase . '/' . $clean . '.php') : false;

        if ($themeFile !== false && $themeBase !== false && str_starts_with($themeFile, $themeBase . DIRECTORY_SEPARATOR)) {
            return $themeFile;
        }

        return VIEW_PATH . '/' . $clean . '.php';
    }

    /**
     * Resolve a public asset URL for the active theme, falling back to the default theme.
     */
    public static function asset(string $path): string
    {
        $clean = ltrim($path, '/');
        if ($clean === '' || str_contains($clean, '..') || str_contains($clean, "\0")) {
            return '/themes/default/style.css';
        }

        $active = self::active();

        if (is_file(PUBLIC_PATH . '/themes/' . $active . '/' . $clean)) {
            return '/themes/' . $active . '/' . $clean;
        }

        return '/themes/default/' . $clean;
    }

    /**
     * Clear cached active theme (useful in tests or after switching).
     */
    public static function resetCache(): void
    {
        self::$activeSlug = null;
    }

    /**
     * @return array<string, mixed>
     */
    private static function readSettings(): array
    {
        $file = STORAGE_PATH . '/settings.json';
        if (!is_file($file)) {
            return [];
        }

        $raw = file_get_contents($file);
        if ($raw === false) {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array<string, mixed> $settings
     */
    private static function writeSettings(array $settings): void
    {
        if (!is_dir(STORAGE_PATH)) {
            mkdir(STORAGE_PATH, 0755, true);
        }

        $json = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException('Failed to encode settings JSON.');
        }

        file_put_contents(STORAGE_PATH . '/settings.json', $json . PHP_EOL, LOCK_EX);
    }
}
