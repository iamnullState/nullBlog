<?php

declare(strict_types=1);

namespace App\Config;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    /** @var array<string, string> */
    private static array $config = [];

    private static ?PDO $connection = null;

    /**
     * Store database credentials (called once in bootstrap.php).
     *
     * @param array<string, string> $config
     */
    public static function configure(array $config): void
    {
        self::$config = $config;
        self::$connection = null;
    }

    /**
     * Return a shared PDO instance (connects lazily on first query).
     */
    public static function connection(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        if (self::$config === []) {
            throw new RuntimeException('Database is not configured. Load bootstrap.php first.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            self::$config['host'] ?? '127.0.0.1',
            self::$config['port'] ?? '3306',
            self::$config['name'] ?? '',
            self::$config['charset'] ?? 'utf8mb4'
        );

        try {
            self::$connection = new PDO(
                $dsn,
                self::$config['user'] ?? '',
                self::$config['pass'] ?? '',
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            throw new RuntimeException('Database connection failed: ' . $e->getMessage(), 0, $e);
        }

        return self::$connection;
    }

    /**
     * Connect to the database server without selecting a database (used by the Install Wizard).
     *
     * @param array<string, string> $config
     */
    public static function serverConnection(array $config): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;charset=%s',
            $config['host'] ?? '127.0.0.1',
            $config['port'] ?? '3306',
            $config['charset'] ?? 'utf8mb4'
        );

        try {
            return new PDO(
                $dsn,
                $config['user'] ?? '',
                $config['pass'] ?? '',
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            throw new RuntimeException('Database server connection failed: ' . $e->getMessage(), 0, $e);
        }
    }
}
