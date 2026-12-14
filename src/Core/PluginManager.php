<?php

declare(strict_types=1);

namespace App\Core;

use App\Config\Database;
use App\Model\Plugin;
use RuntimeException;
use Throwable;

class PluginManager
{
    /** @var array<string, bool> */
    private static array $registeredNamespaces = [];

    /**
     * Discover all plugins in plugins/<slug>/plugin.json merged with database state.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function discover(): array
    {
        $manifests = [];
        $pattern = PLUGIN_PATH . '/*/plugin.json';

        $dbMap = [];
        try {
            foreach (Plugin::all('name', 'ASC', 200) as $row) {
                $dbMap[(string) $row['slug']] = $row;
            }
        } catch (Throwable) {
            // plugins table may not be migrated yet
        }

        foreach (glob($pattern) ?: [] as $manifestFile) {
            $dirSlug = basename(dirname($manifestFile));
            $manifest = self::readManifest($manifestFile, $dirSlug);
            if ($manifest === null) {
                continue;
            }

            $slug = $manifest['slug'];
            $dbRow = $dbMap[$slug] ?? null;

            $manifest['installed'] = $dbRow !== null;
            $manifest['status'] = $dbRow !== null ? (string) ($dbRow['status'] ?? 'inactive') : 'not_installed';
            $manifest['installed_at'] = $dbRow !== null ? (string) ($dbRow['installed_at'] ?? '') : '';

            $manifests[$slug] = $manifest;
        }

        ksort($manifests);

        return $manifests;
    }

    /**
     * Install a discovered plugin (runs install(PDO) and records it in the plugins table).
     */
    public static function install(string $slug): void
    {
        $manifest = self::findManifestOrFail($slug);
        $instance = self::instantiate($manifest);

        $pdo = Database::connection();
        $instance->install($pdo);

        $existing = Plugin::findBySlug($slug);
        $now = date('Y-m-d H:i:s');

        if ($existing === null) {
            Plugin::create([
                'slug'         => $slug,
                'name'         => $manifest['name'],
                'version'      => $manifest['version'],
                'status'       => 'inactive',
                'installed_at' => $now,
            ]);
        } else {
            Plugin::update((int) $existing['id'], [
                'name'    => $manifest['name'],
                'version' => $manifest['version'],
            ]);
        }
    }

    /**
     * Activate an installed plugin.
     */
    public static function activate(string $slug): void
    {
        $existing = Plugin::findBySlug($slug);
        if ($existing === null) {
            throw new RuntimeException("Plugin '{$slug}' must be installed before activation.");
        }

        self::findManifestOrFail($slug);
        Plugin::update((int) $existing['id'], ['status' => 'active']);
    }

    /**
     * Deactivate an active plugin.
     */
    public static function deactivate(string $slug): void
    {
        $existing = Plugin::findBySlug($slug);
        if ($existing === null) {
            return;
        }

        Plugin::update((int) $existing['id'], ['status' => 'inactive']);
    }

    /**
     * Uninstall a plugin (runs uninstall(PDO) and removes its record from plugins table).
     */
    public static function uninstall(string $slug): void
    {
        $existing = Plugin::findBySlug($slug);
        $manifest = self::discover()[$slug] ?? null;

        if ($manifest !== null) {
            $instance = self::instantiate($manifest);
            $instance->uninstall(Database::connection());
        }

        if ($existing !== null) {
            Plugin::delete((int) $existing['id']);
        }
    }

    /**
     * Boot all active plugins on application startup.
     */
    public static function bootActive(Router $router): void
    {
        try {
            $activeRows = Plugin::active();
        } catch (Throwable) {
            return;
        }

        if ($activeRows === []) {
            return;
        }

        $discovered = self::discover();

        foreach ($activeRows as $row) {
            $slug = (string) ($row['slug'] ?? '');
            $manifest = $discovered[$slug] ?? null;
            if ($manifest === null) {
                continue;
            }

            try {
                $instance = self::instantiate($manifest);
                $instance->boot($router);
            } catch (Throwable $e) {
                Security::logError("Plugin '{$slug}' boot failed: " . $e->getMessage());
            }
        }
    }

    /**
     * Register a PSR-4 autoloader for a plugin's namespace -> plugins/<slug>/src/.
     *
     * @param array<string, mixed> $manifest
     */
    public static function registerAutoloader(array $manifest): void
    {
        $prefix = rtrim((string) ($manifest['namespace'] ?? ''), '\\') . '\\';
        $slug = (string) ($manifest['slug'] ?? '');

        if ($prefix === '\\' || $slug === '' || isset(self::$registeredNamespaces[$prefix])) {
            return;
        }

        $baseDir = PLUGIN_PATH . '/' . $slug . '/src/';
        self::$registeredNamespaces[$prefix] = true;

        spl_autoload_register(static function (string $class) use ($prefix, $baseDir): void {
            if (!str_starts_with($class, $prefix)) {
                return;
            }

            $relative = substr($class, strlen($prefix));
            $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
            if (is_file($file)) {
                require_once $file;
            }
        });
    }

    /**
     * @param array<string, mixed> $manifest
     */
    private static function instantiate(array $manifest): PluginInterface
    {
        self::registerAutoloader($manifest);
        $entryClass = (string) ($manifest['entry'] ?? '');

        if ($entryClass === '' || !class_exists($entryClass)) {
            throw new RuntimeException("Plugin entry class not found: {$entryClass}");
        }

        $instance = new $entryClass();
        if (!$instance instanceof PluginInterface) {
            throw new RuntimeException("Plugin entry class must implement PluginInterface: {$entryClass}");
        }

        return $instance;
    }

    /**
     * @return array<string, mixed>
     */
    private static function findManifestOrFail(string $slug): array
    {
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            throw new RuntimeException('Invalid plugin slug.');
        }

        $all = self::discover();
        if (!isset($all[$slug])) {
            throw new RuntimeException("Plugin manifest not found: {$slug}");
        }

        return $all[$slug];
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function readManifest(string $file, string $dirSlug): ?array
    {
        if (!preg_match('/^[a-z0-9-]+$/', $dirSlug)) {
            return null;
        }

        $raw = @file_get_contents($file);
        if ($raw === false) {
            return null;
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return null;
        }

        $slug = (string) ($data['slug'] ?? $dirSlug);
        if ($slug !== $dirSlug || !preg_match('/^[a-z0-9-]+$/', $slug)) {
            return null;
        }

        if (empty($data['name']) || empty($data['namespace']) || empty($data['entry'])) {
            return null;
        }

        return [
            'slug'         => $slug,
            'name'         => (string) $data['name'],
            'version'      => (string) ($data['version'] ?? '1.0.0'),
            'description'  => (string) ($data['description'] ?? ''),
            'author'       => (string) ($data['author'] ?? ''),
            'namespace'    => (string) $data['namespace'],
            'entry'        => (string) $data['entry'],
            'requires_php' => (string) ($data['requires_php'] ?? ''),
        ];
    }
}
