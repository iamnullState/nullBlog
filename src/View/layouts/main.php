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
    <?php View::partial('partials/header', ['appName' => $appName]); ?>

    <main id="main-content" tabindex="-1">
        <?= $content ?>
    </main>

    <?php View::partial('partials/footer', ['appName' => $appName]); ?>

    <?php Hooks::doAction('frontend.footer', $pageContext); ?>
    <script src="/assets/js/app.js" defer></script>
</body>
</html>
