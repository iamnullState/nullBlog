<?php

declare(strict_types=1);

namespace App\Core;

class Password
{
    public const MIN_LENGTH = 12;
    public const MAX_LENGTH = 128;

    /** @var array<int, string> Common weak/breached passwords rejected per OWASP ASVS §2.1.7 */
    private const COMMON_PASSWORDS = [
        'password1234',
        'password12345',
        'password123!',
        'p@ssword1234',
        'admin1234567',
        'administrator',
        'qwerty123456',
        'qwertyuiop12',
        '123456789012',
        'letmein12345',
        'welcome12345',
        'changeme1234',
        'nullblog1234',
        'iloveyou1234',
        'monkey123456',
        'dragon123456',
        'football1234',
        'baseball1234',
        'abc123456789',
        'passw0rd1234',
    ];

    /**
     * Validate a plaintext password against OWASP ASVS / Authentication Cheat Sheet standards.
     *
     * @return array<int, string> Validation error messages (empty when valid)
     */
    public static function validate(string $password, string $username = '', string $email = ''): array
    {
        $errors = [];
        $len = mb_strlen($password, 'UTF-8');

        if ($len < self::MIN_LENGTH) {
            $errors[] = sprintf('Password must be at least %d characters long.', self::MIN_LENGTH);
        }

        if ($len > self::MAX_LENGTH) {
            $errors[] = sprintf('Password must not exceed %d characters.', self::MAX_LENGTH);
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $password)) {
            $errors[] = 'Password must not contain control characters.';
        }

        $classes = 0;
        if (preg_match('/[a-z]/', $password)) {
            $classes++;
        }
        if (preg_match('/[A-Z]/', $password)) {
            $classes++;
        }
        if (preg_match('/[0-9]/', $password)) {
            $classes++;
        }
        if (preg_match('/[^a-zA-Z0-9\s]/', $password)) {
            $classes++;
        }

        if ($classes < 3) {
            $errors[] = 'Password must include at least 3 of: lowercase letters, uppercase letters, numbers, and symbols.';
        }

        // Reject excessive repetition of a single character (e.g. "aaaaaaaaaaaa")
        if (preg_match('/(.)\1{3,}/u', $password)) {
            $errors[] = 'Password must not contain 4 or more identical consecutive characters.';
        }

        $lower = strtolower($password);
        $normalized = preg_replace('/[^a-z0-9]/', '', $lower) ?? $lower;

        foreach (self::COMMON_PASSWORDS as $weak) {
            if ($lower === $weak || $normalized === preg_replace('/[^a-z0-9]/', '', $weak)) {
                $errors[] = 'Password is too common. Choose a unique passphrase or password.';
                break;
            }
        }

        $cleanUser = strtolower(trim($username));
        if (strlen($cleanUser) >= 3 && str_contains($lower, $cleanUser)) {
            $errors[] = 'Password must not contain your username.';
        }

        $emailLocal = strtolower(trim(explode('@', $email)[0] ?? ''));
        if (strlen($emailLocal) >= 3 && str_contains($lower, $emailLocal)) {
            $errors[] = 'Password must not contain your email address.';
        }

        return $errors;
    }

    /**
     * Hash a password using APP_KEY HMAC-SHA256 peppering + Argon2id (or bcrypt fallback).
     */
    public static function hash(string $password): string
    {
        $peppered = self::pepper($password);

        if (defined('PASSWORD_ARGON2ID')) {
            return password_hash($peppered, PASSWORD_ARGON2ID, [
                'memory_cost' => 65536, // 64 MiB (OWASP minimum)
                'time_cost'   => 3,
                'threads'     => 1,
            ]);
        }

        return password_hash($peppered, PASSWORD_DEFAULT, ['cost' => 12]);
    }

    /**
     * Verify a plaintext password against an APP_KEY-peppered password hash.
     */
    public static function verify(string $password, string $hash): bool
    {
        if ($hash === '' || !AppKey::isConfigured()) {
            return false;
        }

        return password_verify(self::pepper($password), $hash);
    }

    /**
     * Verify a legacy un-peppered password hash (used only for seamless migration on login).
     */
    public static function verifyLegacy(string $password, string $hash): bool
    {
        if ($hash === '') {
            return false;
        }

        return password_verify($password, $hash);
    }

    /**
     * Check whether a hash should be upgraded to the current Argon2id parameters.
     */
    public static function needsRehash(string $hash): bool
    {
        if (defined('PASSWORD_ARGON2ID')) {
            return password_needs_rehash($hash, PASSWORD_ARGON2ID, [
                'memory_cost' => 65536,
                'time_cost'   => 3,
                'threads'     => 1,
            ]);
        }

        return password_needs_rehash($hash, PASSWORD_DEFAULT, ['cost' => 12]);
    }

    /**
     * Pepper a password with APP_KEY via HMAC-SHA256 (base64-encoded 44-byte digest).
     */
    private static function pepper(string $password): string
    {
        return base64_encode(hash_hmac('sha256', $password, AppKey::require(), true));
    }
}
