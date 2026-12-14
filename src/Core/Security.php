<?php

declare(strict_types=1);

namespace App\Core;

class Security
{
    private static ?string $cspNonce = null;

    /**
     * Detect whether the current request arrived over HTTPS.
     */
    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }

        if (($_SERVER['SERVER_PORT'] ?? null) === '443') {
            return true;
        }

        // Standard reverse-proxy header (e.g. DDEV nginx-router)
        if (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
            return true;
        }

        return false;
    }

    /**
     * Generate or return the per-request cryptographic CSP nonce.
     */
    public static function cspNonce(): string
    {
        if (self::$cspNonce === null) {
            self::$cspNonce = base64_encode(random_bytes(16));
        }

        return self::$cspNonce;
    }

    /**
     * Send OWASP-recommended HTTP security headers.
     */
    public static function sendHeaders(bool $noCache = false): void
    {
        if (headers_sent()) {
            return;
        }

        header_remove('X-Powered-By');

        $nonce = self::cspNonce();
        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data:",
            "font-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);

        header('Content-Security-Policy: ' . $csp);
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }

        if ($noCache) {
            header('Cache-Control: no-store, no-cache, must-revalidate, private');
            header('Pragma: no-cache');
        }
    }

    /**
     * Get or generate the current session's CSRF token.
     */
    public static function csrfToken(): string
    {
        Session::start();

        $token = $_SESSION['_csrf_token'] ?? null;
        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            $_SESSION['_csrf_token'] = $token;
        }

        return $token;
    }

    /**
     * Render a hidden HTML input containing the CSRF token.
     */
    public static function csrfField(): string
    {
        return '<input type="hidden" name="_csrf" value="' . View::e(self::csrfToken()) . '">';
    }

    /**
     * Validate a submitted CSRF token in constant time.
     */
    public static function verifyCsrf(?string $submitted): bool
    {
        Session::start();

        $expected = $_SESSION['_csrf_token'] ?? null;
        if (!is_string($expected) || !is_string($submitted) || $submitted === '') {
            return false;
        }

        return hash_equals($expected, $submitted);
    }

    /**
     * Sanitize a redirect target to prevent open redirects (e.g. //evil.com).
     */
    public static function safeRedirectPath(?string $url, string $fallback = '/'): string
    {
        if (!is_string($url) || $url === '' || str_starts_with($url, '//')) {
            return $fallback;
        }

        if (preg_match('/[\r\n\x00]/', $url)) {
            return $fallback;
        }

        $host = parse_url($url, PHP_URL_HOST);
        $rawCurrentHost = (string) ($_SERVER['HTTP_HOST'] ?? '');
        $currentHost = (string) (parse_url('http://' . $rawCurrentHost, PHP_URL_HOST) ?? $rawCurrentHost);
        if (is_string($host) && $host !== '' && !hash_equals(strtolower($currentHost), strtolower($host))) {
            return $fallback;
        }

        $path = parse_url($url, PHP_URL_PATH);
        if (!is_string($path) || !str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return $fallback;
        }

        $query = parse_url($url, PHP_URL_QUERY);
        if (is_string($query) && $query !== '') {
            return $path . '?' . $query;
        }

        return $path;
    }

    /**
     * Log an internal error message to storage/logs/app.log without exposing it to users.
     */
    public static function logError(string $message): void
    {
        $logDir = STORAGE_PATH . '/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0750, true);
        }

        $entry = sprintf("[%s] %s\n", date('c'), $message);
        @file_put_contents($logDir . '/app.log', $entry, FILE_APPEND | LOCK_EX);
    }
}
