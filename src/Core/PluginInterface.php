<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

interface PluginInterface
{
    /**
     * Run when the plugin is installed (create tables, seed default plugin data).
     */
    public function install(PDO $pdo): void;

    /**
     * Run when the plugin is uninstalled (clean up plugin tables/state).
     */
    public function uninstall(PDO $pdo): void;

    /**
     * Run on every request while the plugin is active (register routes, hooks, nav items).
     */
    public function boot(Router $router): void;
}
