<?php

declare(strict_types=1);

use App\Controller\AdminController;
use App\Controller\AdminPluginController;
use App\Controller\AdminPostController;
use App\Controller\AuthController;
use App\Controller\FeedController;
use App\Controller\HomeController;
use App\Controller\InstallController;
use App\Controller\MediaController;
use App\Controller\PostController;
use App\Controller\ThemeController;
use App\Core\Router;

/** @var Router $router */

// First-time install wizard (locked once storage/installed.lock exists)
$router->get('/install', [InstallController::class, 'show']);
$router->post('/install', [InstallController::class, 'install']);

// Frontend routes (themed)
$router->get('/', [HomeController::class, 'index']);
$router->get('/about', [HomeController::class, 'about']);
$router->get('/policies', [HomeController::class, 'policies']);
$router->get('/posts', [PostController::class, 'index']);
$router->get('/posts/{slug}', [PostController::class, 'show']);
$router->get('/feed.xml', [FeedController::class, 'rss']);
$router->get('/feed.json', [FeedController::class, 'jsonFeed']);
$router->get('/sitemap.xml', [FeedController::class, 'sitemap']);
$router->get('/robots.txt', [FeedController::class, 'robots']);
$router->post('/theme', [ThemeController::class, 'switch']);

// Backend / Admin authentication routes (static UI)
$router->get('/admin/setup-password', [AuthController::class, 'setupPasswordForm']);
$router->post('/admin/setup-password', [AuthController::class, 'setupPassword']);
$router->get('/admin/login', [AuthController::class, 'loginForm']);
$router->post('/admin/login', [AuthController::class, 'login']);
$router->post('/admin/logout', [AuthController::class, 'logout']);

// Protected Backend / Admin routes (static UI)
$router->get('/admin', [AdminController::class, 'dashboard']);
$router->get('/admin/posts', [AdminPostController::class, 'index']);
$router->get('/admin/posts/create', [AdminPostController::class, 'createForm']);
$router->post('/admin/posts', [AdminPostController::class, 'store']);
$router->get('/admin/posts/{id}/edit', [AdminPostController::class, 'editForm']);
$router->post('/admin/posts/{id}', [AdminPostController::class, 'update']);
$router->post('/admin/posts/{id}/pin', [AdminPostController::class, 'togglePin']);
$router->post('/admin/posts/{id}/delete', [AdminPostController::class, 'delete']);
$router->get('/admin/media', [MediaController::class, 'index']);
$router->get('/admin/media/json', [MediaController::class, 'listJson']);
$router->post('/admin/media', [MediaController::class, 'upload']);
$router->post('/admin/media/{id}', [MediaController::class, 'update']);
$router->post('/admin/media/{id}/delete', [MediaController::class, 'delete']);
$router->get('/admin/plugins', [AdminPluginController::class, 'index']);
$router->post('/admin/plugins/{slug}/install', [AdminPluginController::class, 'install']);
$router->post('/admin/plugins/{slug}/activate', [AdminPluginController::class, 'activate']);
$router->post('/admin/plugins/{slug}/deactivate', [AdminPluginController::class, 'deactivate']);
$router->post('/admin/plugins/{slug}/uninstall', [AdminPluginController::class, 'uninstall']);
$router->get('/admin/themes', [AdminController::class, 'themes']);
$router->post('/admin/themes', [AdminController::class, 'activateTheme']);
$router->get('/admin/settings', [AdminController::class, 'settings']);
$router->post('/admin/settings', [AdminController::class, 'saveSettings']);
$router->post('/admin/settings/password', [AdminController::class, 'changePassword']);
$router->post('/admin/settings/categories', [AdminController::class, 'createCategory']);
$router->post('/admin/settings/categories/{id}', [AdminController::class, 'updateCategory']);
$router->post('/admin/settings/categories/{id}/delete', [AdminController::class, 'deleteCategory']);
$router->post('/admin/settings/tags/prune', [AdminController::class, 'pruneTags']);
