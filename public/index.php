<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Config/bootstrap.php';

use App\Core\PluginManager;
use App\Core\Router;

$router = new Router();

// Register core application routes
require_once SRC_PATH . '/Config/routes.php';

// Boot active plugins (allows plugins to register routes and hooks)
PluginManager::bootActive($router);

// Dispatch the incoming HTTP request
$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/'
);
