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
    <?php View::partial('partials/header', ['appName' => $appName]); ?>

    <main id="main-content" tabindex="-1">
        <?= $content ?>
    </main>

    <?php View::partial('partials/footer', ['appName' => $appName]); ?>

    <?php Hooks::doAction('frontend.footer', $pageContext); ?>
    <script src="/assets/js/app.js" defer></script>
</body>
</html>
