<?php

declare(strict_types=1);

namespace App\Core;

class Session
{
    private const DEFAULT_TIMEOUT = 1800; // 30 minutes

    /**
     * Start a hardened PHP session with idle-timeout enforcement.
     */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            self::enforceTimeout();
            return;
        }

        if (headers_sent()) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');

        session_name('nullblog_sid');
        session_set_cookie_params([
            'lifetime' => 0, // Non-persistent session cookie (OWASP-AUTHSM-005)
            'path'     => '/',
            'secure'   => Security::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
        self::enforceTimeout();
    }

    /**
     * Regenerate the session ID (call on login / privilege transitions).
     */
    public static function regenerate(): void
    {
        self::start();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            $_SESSION['_last_activity'] = time();
        }
    }

    /**
     * Completely destroy the session and expire its cookie (OWASP-AUTHSM-004).
     */
    public static function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = [];

        if (!headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 3600,
                'path'     => $params['path'] ?? '/',
                'domain'   => $params['domain'] ?? '',
                'secure'   => (bool) ($params['secure'] ?? false),
                'httponly' => (bool) ($params['httponly'] ?? true),
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();
    }

    /**
     * Store a one-time flash message in the session.
     */
    public static function flash(string $key, string $message): void
    {
        self::start();
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['_flash'][$key] = $message;
        }
    }

    /**
     * Retrieve and remove a one-time flash message from the session.
     */
    public static function getFlash(string $key): ?string
    {
        self::start();
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return null;
        }

        $value = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * Invalidate expired sessions after inactivity (OWASP-AUTHSM-002).
     */
    private static function enforceTimeout(): void
    {
        $timeout = (int) env('SESSION_LIFETIME', self::DEFAULT_TIMEOUT);
        if ($timeout <= 0) {
            $timeout = self::DEFAULT_TIMEOUT;
        }

        $now = time();
        $last = $_SESSION['_last_activity'] ?? null;

        if (is_int($last) && ($now - $last) > $timeout) {
            $_SESSION = [];
            session_regenerate_id(true);
        }

        $_SESSION['_last_activity'] = $now;
    }
}
