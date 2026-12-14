<?php

declare(strict_types=1);

use App\Core\Hooks;
use App\Core\Security;
use App\Core\Theme;
use App\Core\View;
use App\Model\Setting;

$site = Setting::site();
$appName = $site['site_name'];
$pageTitle = isset($title) ? "{$title} | {$appName}" : $appName;
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$pluginNav = Hooks::applyFilter('frontend.nav', []);
$pageContext = [
    'title' => $title ?? null,
    'post'  => $post ?? null,
    'site'  => $site,
];
$canonicalScheme = Security::isHttps() ? 'https' : 'http';
$canonicalHost = preg_replace('/[^a-zA-Z0-9.\-:]/', '', trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'))) ?: 'localhost';
$canonicalPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$canonicalPath = is_string($canonicalPath) && $canonicalPath !== '' ? $canonicalPath : '/';
$canonicalUrl = $canonicalScheme . '://' . $canonicalHost . $canonicalPath;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::e($pageTitle) ?></title>
    <link rel="canonical" href="<?= View::e($canonicalUrl) ?>">
    <link rel="alternate" type="application/rss+xml" title="<?= View::e($appName) ?> RSS" href="/feed.xml">
    <link rel="alternate" type="application/feed+json" title="<?= View::e($appName) ?> JSON Feed" href="/feed.json">
    <script nonce="<?= View::e(Security::cspNonce()) ?>">
        (function () {
            var m = null;
            try { m = localStorage.getItem('nullblog_color_mode'); } catch (e) {}
            if (m !== 'light' && m !== 'dark') {
                m = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-color-mode', m);
        })();
    </script>
    <link rel="stylesheet" href="<?= View::e(Theme::asset('style.css')) ?>">
    <?php Hooks::doAction('frontend.head', $pageContext); ?>
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <div class="site-container">
        <div class="layout-shell">
            <header class="layout-sidebar">
                <div class="sidebar-top">
                    <a class="site-brand" href="/"><?= View::e($appName) ?></a>
                    <button
                        type="button"
                        class="nav-hamburger"
                        data-nav-toggle
                        aria-controls="default-primary-nav"
                        aria-expanded="false"
                        aria-label="Open navigation menu"
                    >
                        <svg class="nav-icon-open" viewBox="0 0 24 24" aria-hidden="true">
                            <line x1="3" y1="6" x2="21" y2="6"/>
                            <line x1="3" y1="12" x2="21" y2="12"/>
                            <line x1="3" y1="18" x2="21" y2="18"/>
                        </svg>
                        <svg class="nav-icon-close" viewBox="0 0 24 24" aria-hidden="true">
                            <line x1="18" y1="6" x2="6" y2="18"/>
                            <line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>

                <nav id="default-primary-nav" class="site-nav" data-nav-menu aria-label="Primary navigation">
                    <ul class="site-nav-list">
                        <li><a href="/" <?= $currentPath === '/' ? 'aria-current="page"' : '' ?>>Home</a></li>
                        <li><a href="/posts" <?= str_starts_with($currentPath, '/posts') ? 'aria-current="page"' : '' ?>>Content</a></li>
                        <?php if (is_array($pluginNav)): ?>
                            <?php
                            $navContainsPath = static function (array $nodes, string $target) use (&$navContainsPath): bool {
                                foreach ($nodes as $n) {
                                    if (!empty($n['href']) && $n['href'] === $target) {
                                        return true;
                                    }
                                    if (!empty($n['children']) && is_array($n['children']) && $navContainsPath($n['children'], $target)) {
                                        return true;
                                    }
                                }
                                return false;
                            };

                            $renderNavItems = static function (array $items, int $depth = 0) use (&$renderNavItems, &$navContainsPath, $currentPath): void {
                                foreach ($items as $item) {
                                    if (empty($item['href']) || empty($item['label'])) {
                                        continue;
                                    }
                                    $href = (string) $item['href'];
                                    $label = (string) $item['label'];
                                    $children = (isset($item['children']) && is_array($item['children'])) ? $item['children'] : [];
                                    $hasChildren = $children !== [];
                                    $isActive = ($currentPath === $href);
                                    $hasActiveChild = $hasChildren && $navContainsPath($children, $currentPath);
                                    ?>
                                    <li class="site-nav-item<?= $hasChildren ? ' has-children' : '' ?><?= $hasActiveChild ? ' has-active-child is-expanded' : '' ?>"<?= $hasChildren ? ' data-nav-group' : '' ?>>
                                        <?php if ($hasChildren): ?>
                                            <div class="site-nav-row">
                                                <a href="<?= View::e($href) ?>" <?= $isActive ? 'aria-current="page"' : '' ?>>
                                                    <?= View::e($label) ?>
                                                </a>
                                                <button
                                                    type="button"
                                                    class="site-nav-toggle"
                                                    data-nav-subtoggle
                                                    aria-expanded="<?= $hasActiveChild ? 'true' : 'false' ?>"
                                                    aria-label="Toggle <?= View::e($label) ?> submenu"
                                                    title="Toggle <?= View::e($label) ?> submenu"
                                                >
                                                    <svg class="site-nav-chevron" viewBox="0 0 24 24" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                                                </button>
                                            </div>
                                            <ul class="site-nav-sublist" data-nav-sublist>
                                                <?php $renderNavItems($children, $depth + 1); ?>
                                            </ul>
                                        <?php else: ?>
                                            <a href="<?= View::e($href) ?>" <?= $isActive ? 'aria-current="page"' : '' ?>>
                                                <?= View::e($label) ?>
                                            </a>
                                        <?php endif; ?>
                                    </li>
                                    <?php
                                }
                            };

                            $renderNavItems($pluginNav);
                            ?>
                        <?php endif; ?>
                        <li><a href="/about" <?= $currentPath === '/about' ? 'aria-current="page"' : '' ?>>About</a></li>
                        <li><a href="/admin">Admin</a></li>
                    </ul>

                    <?php View::partial('partials/footer', ['appName' => $appName]); ?>
                </nav>
            </header>

            <div class="layout-content">
                <main id="main-content" tabindex="-1">
                    <?= $content ?>
                </main>
            </div>
        </div>
    </div>

    <?php Hooks::doAction('frontend.footer', $pageContext); ?>
    <script src="/assets/js/app.js" defer></script>
</body>
</html>
