<?php

declare(strict_types=1);

use App\Config\Database;
use App\Core\AppKey;
use App\Core\Security;
use App\Core\View;

// Base project paths
define('ROOT_PATH', dirname(__DIR__, 2));
define('SRC_PATH', ROOT_PATH . '/src');
define('VIEW_PATH', SRC_PATH . '/View');
define('THEME_PATH', ROOT_PATH . '/themes');
define('PLUGIN_PATH', ROOT_PATH . '/plugins');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('STORAGE_PATH', ROOT_PATH . '/storage');

// Optional Composer autoloader
$composerAutoload = ROOT_PATH . '/vendor/autoload.php';
if (is_file($composerAutoload)) {
    require_once $composerAutoload;
}

// Lightweight PSR-4 autoloader for the App\ namespace -> src/
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = SRC_PATH . '/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

// Load .env file into environment variables
$envFile = ROOT_PATH . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    if ($lines !== false) {
        foreach ($lines as $line) {
            $line = trim($line);

            // Skip comments and invalid lines
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            // Strip matching surrounding quotes
            if (
                strlen($value) >= 2 &&
                (($value[0] === '"' && $value[-1] === '"') || ($value[0] === "'" && $value[-1] === "'"))
            ) {
                $value = substr($value, 1, -1);
            }

            // Do not overwrite variables already provided by the server/container
            if (getenv($key) === false && !array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
                putenv("{$key}={$value}");
            }
        }
    }
}

// Helper to read environment values with a fallback
if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        if ($value === false || $value === null) {
            return $default;
        }

        return $value;
    }
}

// Error reporting based on APP_DEBUG (OWASP-EH-001)
$debug = filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN);
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('expose_php', '0');

set_exception_handler(static function (Throwable $e) use ($debug): void {
    Security::logError(sprintf(
        '%s: %s in %s:%d',
        $e::class,
        $e->getMessage(),
        $e->getFile(),
        $e->getLine()
    ));

    if (!headers_sent()) {
        http_response_code(500);
        Security::sendHeaders(true);
    }

    try {
        View::render('errors/500', [
            'title'   => '500 Internal Server Error',
            'message' => $debug ? $e->getMessage() : 'An unexpected error occurred.',
        ], 'layouts/main', false);
    } catch (Throwable) {
        echo 'Internal Server Error';
    }
});

// Configure database credentials from environment
Database::configure([
    'host'    => (string) env('DB_HOST', '127.0.0.1'),
    'port'    => (string) env('DB_PORT', '3306'),
    'name'    => (string) env('DB_NAME', 'db'),
    'user'    => (string) env('DB_USER', 'db'),
    'pass'    => (string) env('DB_PASS', 'db'),
    'charset' => (string) env('DB_CHARSET', 'utf8mb4'),
]);

// Enforce APP_KEY presence on HTTP boot (except first-time /install wizard)
if (PHP_SAPI !== 'cli') {
    $bootPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $bootPath = is_string($bootPath) ? '/' . trim($bootPath, '/') : '/';

    if ($bootPath !== '/install' && !AppKey::isConfigured()) {
        if (!headers_sent()) {
            http_response_code(503);
            Security::sendHeaders(true);
        }
        require VIEW_PATH . '/errors/app-key.php';
        exit;
    }
}
