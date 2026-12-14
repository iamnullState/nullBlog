<?php

declare(strict_types=1);

use App\Core\Hooks;
use App\Core\Security;
use App\Core\Theme;
use App\Core\View;
use App\Model\Setting;

$site = Setting::site();
$appName = $site['site_name'];
$pageTitle = isset($title) ? "{$title} :: {$appName}" : $appName;
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$pluginNav = Hooks::applyFilter('frontend.nav', []);
$pageContext = [
    'title' => $title ?? null,
    'post'  => $post ?? null,
    'site'  => $site,
];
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
        })();
    </script>
    <link rel="stylesheet" href="<?= View::e(Theme::asset('style.css')) ?>">
    <?php Hooks::doAction('frontend.head', $pageContext); ?>
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <div class="retro-frame">
        <header class="retro-banner">
            <a class="retro-brand site-brand" href="/">[ <?= View::e($appName) ?> ]</a>
            <nav class="retro-nav" aria-label="Primary navigation">
                <a href="/" <?= $currentPath === '/' ? 'aria-current="page"' : '' ?>>/home</a>
                <a href="/posts" <?= str_starts_with($currentPath, '/posts') ? 'aria-current="page"' : '' ?>>/content</a>
                <?php if (is_array($pluginNav)): ?>
                    <?php foreach ($pluginNav as $item): ?>
                        <?php if (!empty($item['href']) && !empty($item['label'])): ?>
                            <a href="<?= View::e((string) $item['href']) ?>" <?= $currentPath === $item['href'] ? 'aria-current="page"' : '' ?>><?= View::e((string) $item['label']) ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
                <a href="/about" <?= $currentPath === '/about' ? 'aria-current="page"' : '' ?>>/about</a>
                <a href="/admin">/admin</a>
            </nav>
        </header>

        <main id="main-content" tabindex="-1">
            <?= $content ?>
        </main>

        <footer class="retro-footer">
            <span>&copy; <?= date('Y') ?> <?= View::e($appName) ?></span>
            <nav aria-label="Footer navigation" class="cluster">
                <a href="/policies">/policies</a>
                <?php Hooks::doAction('frontend.footer.links'); ?>
            </nav>
        </footer>
    </div>

    <?php Hooks::doAction('frontend.footer', $pageContext); ?>
    <script src="/assets/js/app.js" defer></script>
</body>
</html>
