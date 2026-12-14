<?php

declare(strict_types=1);

namespace App\Core;

use App\Model\User;
use Throwable;

class Auth
{
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 900; // 15 minutes

    /**
     * Check whether an authenticated admin session is active.
     */
    public static function check(): bool
    {
        Session::start();

        return ($_SESSION['_admin_authenticated'] ?? false) === true
            && is_string($_SESSION['_admin_user'] ?? null);
    }

    /**
     * Return the currently authenticated admin username, if any.
     */
    public static function user(): ?string
    {
        return self::check() ? (string) $_SESSION['_admin_user'] : null;
    }

    /**
     * Check whether admin credentials have been configured in .env.
     */
    public static function isConfigured(): bool
    {
        if (Installer::isInstalled()) {
            return true;
        }

        $user = trim((string) env('ADMIN_USER', ''));
        $hash = trim((string) env('ADMIN_PASSWORD_HASH', ''));

        return $user !== '' && $hash !== '';
    }

    /**
     * Check if the current client IP is temporarily locked out due to failed logins.
     */
    public static function isLockedOut(): bool
    {
        $record = self::readAttempts();
        $lockedUntil = (int) ($record['locked_until'] ?? 0);

        return $lockedUntil > time();
    }

    /**
     * Attempt admin authentication with rate limiting and constant-time checks.
     *
     * @return array{ok: bool, error: ?string}
     */
    public static function attempt(string $username, string $password): array
    {
        if (!self::isConfigured()) {
            return [
                'ok'    => false,
                'error' => 'Admin login is not configured. Set ADMIN_USER and ADMIN_PASSWORD_HASH in .env.',
            ];
        }

        if (self::isLockedOut()) {
            return [
                'ok'    => false,
                'error' => 'Too many failed login attempts. Please try again later.',
            ];
        }

        // Reject blank credentials (OWASP-AUTHN-010)
        if ($username === '' || $password === '') {
            self::recordFailure();
            return ['ok' => false, 'error' => 'Invalid credentials.'];
        }

        $authenticatedUser = null;

        // 1. Try database-backed users table via ORM first
        try {
            $dbUser = User::findByUsername($username);
            if (
                $dbUser !== null &&
                ($dbUser['role'] ?? '') === 'admin' &&
                password_verify($password, (string) ($dbUser['password_hash'] ?? ''))
            ) {
                $authenticatedUser = (string) $dbUser['username'];
            }
        } catch (Throwable) {
            // Fall through to .env credentials if DB is unavailable
        }

        // 2. Fallback to .env ADMIN_USER / ADMIN_PASSWORD_HASH
        if ($authenticatedUser === null) {
            $expectedUser = (string) env('ADMIN_USER', '');
            $expectedHash = (string) env('ADMIN_PASSWORD_HASH', '');

            if (
                $expectedUser !== '' &&
                $expectedHash !== '' &&
                hash_equals($expectedUser, $username) &&
                password_verify($password, $expectedHash)
            ) {
                $authenticatedUser = $expectedUser;
            }
        }

        if ($authenticatedUser === null) {
            self::recordFailure();
            // Generic message prevents username enumeration (OWASP-EH-002)
            return ['ok' => false, 'error' => 'Invalid credentials.'];
        }

        self::clearFailures();
        Session::regenerate();
        $_SESSION['_admin_authenticated'] = true;
        $_SESSION['_admin_user'] = $authenticatedUser;

        return ['ok' => true, 'error' => null];
    }

    /**
     * Log out the admin user and destroy the session.
     */
    public static function logout(): void
    {
        Session::start();
        Session::destroy();
    }

    private static function rateLimitFile(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');
        $key = hash('sha256', $ip);

        return STORAGE_PATH . '/rate_limits/login_' . $key . '.json';
    }

    /**
     * @return array<string, int>
     */
    private static function readAttempts(): array
    {
        $file = self::rateLimitFile();
        if (!is_file($file)) {
            return ['count' => 0, 'locked_until' => 0];
        }

        $raw = @file_get_contents($file);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        if (!is_array($decoded)) {
            return ['count' => 0, 'locked_until' => 0];
        }

        return [
            'count'        => (int) ($decoded['count'] ?? 0),
            'locked_until' => (int) ($decoded['locked_until'] ?? 0),
        ];
    }

    private static function recordFailure(): void
    {
        $dir = STORAGE_PATH . '/rate_limits';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }

        $record = self::readAttempts();
        $now = time();

        if ($record['locked_until'] > 0 && $record['locked_until'] <= $now) {
            $record = ['count' => 0, 'locked_until' => 0];
        }

        $record['count']++;
        if ($record['count'] >= self::MAX_ATTEMPTS) {
            $record['locked_until'] = $now + self::LOCKOUT_SECONDS;
        }

        @file_put_contents(
            self::rateLimitFile(),
            json_encode($record, JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );
    }

    private static function clearFailures(): void
    {
        $file = self::rateLimitFile();
        if (is_file($file)) {
            @unlink($file);
        }
    }
}
