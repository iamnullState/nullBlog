<?php

declare(strict_types=1);

use App\Core\Security;
use App\Core\View;
use App\Model\Setting;

$site = Setting::site();
$appName = $site['site_name'];
$pageTitle = isset($title) ? "{$title} | {$appName}" : $appName;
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
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <main id="main-content" tabindex="-1" style="min-height: 100vh; display: flex; flex-direction: column; justify-content: center; align-items: center; padding: 1.5rem;">
        <header style="margin-bottom: 1.25rem; text-align: center;">
            <a href="/" style="font-size: 1.25rem; font-weight: 700; color: var(--admin-text); text-decoration: none;">
                <?= View::e($appName) ?>
            </a>
        </header>

        <?= $content ?>

        <footer style="margin-top: 1.25rem; font-size: 0.85rem;">
            <a href="/" style="color: var(--admin-muted); text-decoration: none;">&larr; Return to <?= View::e($appName) ?></a>
        </footer>
    </main>
</body>
</html>
