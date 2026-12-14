<?php

declare(strict_types=1);

namespace App\Core;

use App\Model\User;
use Throwable;

class Auth
{
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 900; // 15 minutes
    // Pre-computed bcrypt dummy hash used to keep failed-login timing uniform
    private const DUMMY_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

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
     * Check whether admin credentials have been configured in the database or .env.
     */
    public static function isConfigured(): bool
    {
        try {
            $admins = User::where('role', 'admin', 'id', 'ASC', 1);
            if ($admins !== [] && !empty($admins[0]['password_hash'])) {
                return true;
            }
        } catch (Throwable) {
            // DB may not be available yet; fall back to .env
        }

        $user = trim((string) env('ADMIN_USER', ''));
        $hash = trim((string) env('ADMIN_PASSWORD_HASH', ''));

        return $user !== '' && $hash !== '';
    }

    /**
     * Check whether the app needs initial OWASP admin password setup.
     */
    public static function needsPasswordSetup(): bool
    {
        return AppKey::isConfigured() && !self::isConfigured();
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
                'error' => 'Admin password is not configured yet. Complete admin password setup first.',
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
        $verifiedPassword = false;

        // 1. Try database-backed users table via ORM first
        try {
            $dbUser = User::findByUsername($username);
            if ($dbUser !== null && ($dbUser['role'] ?? '') === 'admin') {
                $storedHash = (string) ($dbUser['password_hash'] ?? '');
                $verifiedPassword = true;

                if (Password::verify($password, $storedHash)) {
                    $authenticatedUser = (string) $dbUser['username'];
                    if (Password::needsRehash($storedHash)) {
                        User::update((int) $dbUser['id'], ['password_hash' => Password::hash($password)]);
                    }
                } elseif (Password::verifyLegacy($password, $storedHash)) {
                    // Transparently upgrade legacy un-peppered hash to APP_KEY + Argon2id
                    $authenticatedUser = (string) $dbUser['username'];
                    User::update((int) $dbUser['id'], ['password_hash' => Password::hash($password)]);
                }
            }
        } catch (Throwable) {
            // Fall through to .env credentials if DB is unavailable
        }

        // 2. Fallback to .env ADMIN_USER / ADMIN_PASSWORD_HASH
        if ($authenticatedUser === null) {
            $expectedUser = (string) env('ADMIN_USER', '');
            $expectedHash = (string) env('ADMIN_PASSWORD_HASH', '');

            if ($expectedUser !== '' && $expectedHash !== '') {
                $userMatches = hash_equals($expectedUser, $username);
                $verifiedPassword = true;
                $passMatches = Password::verify($password, $expectedHash)
                    || Password::verifyLegacy($password, $expectedHash);

                if ($passMatches && $userMatches) {
                    $authenticatedUser = $expectedUser;
                }
            }
        }

        // Equalize response timing when username does not exist (prevents username enumeration)
        if (!$verifiedPassword) {
            password_verify($password, self::DUMMY_HASH);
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
     * Verify the current password for an authenticated admin before allowing password rotation.
     */
    public static function verifyCurrentPassword(string $username, string $password): bool
    {
        if ($username === '' || $password === '') {
            return false;
        }

        try {
            $dbUser = User::findByUsername($username);
            if ($dbUser !== null && ($dbUser['role'] ?? '') === 'admin') {
                $hash = (string) ($dbUser['password_hash'] ?? '');
                if (Password::verify($password, $hash) || Password::verifyLegacy($password, $hash)) {
                    return true;
                }
            }
        } catch (Throwable) {
            // Fall back to .env
        }

        $expectedUser = (string) env('ADMIN_USER', '');
        $expectedHash = (string) env('ADMIN_PASSWORD_HASH', '');

        if ($expectedUser !== '' && $expectedHash !== '' && hash_equals($expectedUser, $username)) {
            return Password::verify($password, $expectedHash)
                || Password::verifyLegacy($password, $expectedHash);
        }

        return false;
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

    /**
     * Remove expired or stale rate-limit JSON files from storage/rate_limits/.
     */
    public static function pruneRateLimits(int $maxAgeSeconds = self::LOCKOUT_SECONDS): int
    {
        $dir = STORAGE_PATH . '/rate_limits';
        if (!is_dir($dir)) {
            return 0;
        }

        $now = time();
        $removed = 0;

        foreach (glob($dir . '/login_*.json') ?: [] as $file) {
            if (!is_file($file)) {
                continue;
            }

            $raw = @file_get_contents($file);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            $lockedUntil = is_array($decoded) ? (int) ($decoded['locked_until'] ?? 0) : 0;
            $mtime = @filemtime($file) ?: 0;

            $expiredLock = ($lockedUntil > 0 && $lockedUntil <= $now);
            $staleAttempt = ($lockedUntil === 0 && ($now - $mtime) >= $maxAgeSeconds);
            $corrupted = !is_array($decoded);

            if ($expiredLock || $staleAttempt || $corrupted) {
                if (@unlink($file)) {
                    $removed++;
                }
            }
        }

        return $removed;
    }

    private static function recordFailure(): void
    {
        $dir = STORAGE_PATH . '/rate_limits';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }

        // Opportunistic periodic cleanup (~5% of failed logins)
        if (random_int(1, 20) === 1) {
            self::pruneRateLimits();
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
