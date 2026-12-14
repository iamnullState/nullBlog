<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Hooks;
use App\Core\Security;
use App\Core\View;
use App\Model\Setting;

$site = Setting::site();
$appName = $site['site_name'];
$pageTitle = isset($title) ? "{$title} | {$appName} Admin" : "{$appName} Admin";
$currentNav = $activeNav ?? '';
$isAuthenticated = Auth::check();
$adminUser = $isAuthenticated ? (Auth::user() ?? 'Admin') : 'Admin';
$pluginNavItems = $isAuthenticated ? Hooks::applyFilter('admin.nav', []) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::e($pageTitle) ?></title>
    <script nonce="<?= View::e(Security::cspNonce()) ?>">
        (function () {
            var m = null;
            try { m = localStorage.getItem('nullblog_color_mode'); } catch (e) {}
            if (m !== 'light' && m !== 'dark') {
                m = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-color-mode', m);

            try {
                if (localStorage.getItem('nullblog_sidebar_collapsed') === '1') {
                    document.documentElement.setAttribute('data-sidebar-collapsed', 'true');
                }
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <div class="admin-shell">
        <aside id="admin-sidebar" class="admin-sidebar" aria-label="Admin sidebar">
            <header class="admin-sidebar-header">
                <a class="admin-brand" href="/" title="View <?= View::e($appName) ?> frontend">
                    <span class="admin-brand-text">
                        <?= View::e($appName) ?>
                        <small><?= View::e($adminUser) ?></small>
                    </span>
                </a>
                <button
                    type="button"
                    class="admin-sidebar-toggle"
                    data-sidebar-toggle
                    aria-controls="admin-sidebar"
                    aria-expanded="true"
                    aria-label="Toggle sidebar"
                    title="Collapse sidebar"
                >
                    <svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/></svg>
                </button>
            </header>

            <nav class="admin-nav" aria-label="Admin navigation">
                <?php if ($isAuthenticated): ?>
                    <a href="/admin" title="Dashboard" aria-label="Dashboard" class="<?= $currentNav === 'dashboard' ? 'active' : '' ?>" <?= $currentNav === 'dashboard' ? 'aria-current="page"' : '' ?>>
                        <svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                        <span class="admin-nav-label">Dashboard</span>
                    </a>

                    <a href="/admin/posts" title="Posts" aria-label="Posts" class="<?= $currentNav === 'posts' ? 'active' : '' ?>" <?= $currentNav === 'posts' ? 'aria-current="page"' : '' ?>>
                        <svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/></svg>
                        <span class="admin-nav-label">Posts</span>
                    </a>

                    <a href="/admin/media" title="Media" aria-label="Media" class="<?= $currentNav === 'media' ? 'active' : '' ?>" <?= $currentNav === 'media' ? 'aria-current="page"' : '' ?>>
                        <svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                        <span class="admin-nav-label">Media</span>
                    </a>

                    <?php if (is_array($pluginNavItems)): ?>
                        <?php foreach ($pluginNavItems as $item): ?>
                            <?php
                            $pKey = (string) ($item['key'] ?? '');
                            $pHref = (string) ($item['href'] ?? '');
                            $pLabel = (string) ($item['label'] ?? '');
                            ?>
                            <?php if ($pHref !== '' && $pLabel !== ''): ?>
                                <a href="<?= View::e($pHref) ?>" title="<?= View::e($pLabel) ?>" aria-label="<?= View::e($pLabel) ?>" class="<?= $currentNav === $pKey ? 'active' : '' ?>" <?= $currentNav === $pKey ? 'aria-current="page"' : '' ?>>
                                    <svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                                    <span class="admin-nav-label"><?= View::e($pLabel) ?></span>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <div class="admin-nav-bottom">
                        <a href="/admin/settings" title="Settings" aria-label="Settings" class="<?= $currentNav === 'settings' ? 'active' : '' ?>" <?= $currentNav === 'settings' ? 'aria-current="page"' : '' ?>>
                            <svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                            <span class="admin-nav-label">Settings</span>
                        </a>

                        <form method="post" action="/admin/logout" class="admin-nav-form">
                            <?= Security::csrfField() ?>
                            <button type="submit" class="admin-nav-btn" title="Logout" aria-label="Logout">
                                <svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                                <span class="admin-nav-label">Logout</span>
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </nav>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <h1><?= View::e($title ?? 'Admin') ?></h1>
            </header>

            <main id="main-content" class="admin-content" tabindex="-1">
                <?= $content ?>
            </main>
        </div>
    </div>

    <script src="/assets/js/admin.js" defer></script>
</body>
</html>
