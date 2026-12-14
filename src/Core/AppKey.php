<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class AppKey
{
    private const MIN_KEY_BYTES = 32; // 256-bit minimum key entropy

    /**
     * Generate a cryptographically secure 256-bit APP_KEY value for .env.
     */
    public static function generate(): string
    {
        return 'base64:' . base64_encode(random_bytes(self::MIN_KEY_BYTES));
    }

    /**
     * Decode and return the raw binary APP_KEY bytes, or null if missing/invalid.
     */
    public static function raw(): ?string
    {
        $configured = trim((string) env('APP_KEY', ''));
        if ($configured === '') {
            return null;
        }

        if (str_starts_with($configured, 'base64:')) {
            $decoded = base64_decode(substr($configured, 7), true);
            if ($decoded === false || strlen($decoded) < self::MIN_KEY_BYTES) {
                return null;
            }

            return $decoded;
        }

        if (ctype_xdigit($configured) && strlen($configured) >= (self::MIN_KEY_BYTES * 2) && (strlen($configured) % 2) === 0) {
            $decoded = hex2bin($configured);
            if ($decoded !== false && strlen($decoded) >= self::MIN_KEY_BYTES) {
                return $decoded;
            }
        }

        return strlen($configured) >= self::MIN_KEY_BYTES ? $configured : null;
    }

    /**
     * Check whether a valid high-entropy APP_KEY is configured in .env.
     */
    public static function isConfigured(): bool
    {
        return self::raw() !== null;
    }

    /**
     * Return raw APP_KEY bytes or fail closed with a clear operator message.
     */
    public static function require(): string
    {
        $raw = self::raw();
        if ($raw === null) {
            throw new RuntimeException(
                'APP_KEY is missing or invalid in .env (minimum 32 random bytes). Generate one with: php bin/app-key.php --write'
            );
        }

        return $raw;
    }

    /**
     * Write or update a key=value line inside .env with restrictive 0600 permissions.
     */
    public static function upsertEnvKey(string $key, string $value, bool $singleQuote = false): void
    {
        if (!preg_match('/^[A-Z0-9_]+$/', $key)) {
            throw new RuntimeException('Invalid environment key name.');
        }

        $cleanValue = str_replace(["\r", "\n", "\0"], '', $value);
        $formatted = $singleQuote
            ? $key . "='" . str_replace("'", '', $cleanValue) . "'"
            : $key . '=' . $cleanValue;

        $envPath = ROOT_PATH . '/.env';
        $lines = is_file($envPath)
            ? (file($envPath, FILE_IGNORE_NEW_LINES) ?: [])
            : [];

        $updated = false;
        foreach ($lines as $i => $line) {
            if (preg_match('/^\s*' . preg_quote($key, '/') . '\s*=/', $line)) {
                $lines[$i] = $formatted;
                $updated = true;
                break;
            }
        }

        if (!$updated) {
            array_unshift($lines, $formatted);
        }

        file_put_contents($envPath, implode("\n", $lines) . "\n", LOCK_EX);
        @chmod($envPath, 0600);

        $_ENV[$key] = $cleanValue;
        $_SERVER[$key] = $cleanValue;
        putenv("{$key}={$cleanValue}");
    }
}
