<?php

declare(strict_types=1);

use App\Core\Security;
use App\Core\View;

$pageTitle = isset($title) ? "{$title} | nullBlog" : 'Install | nullBlog';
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
    <div style="max-width: 640px; margin: 2rem auto; padding: 0 1rem;">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <div>
                <h1 style="margin: 0; font-size: 1.35rem;"><?= View::e($title ?? 'Install') ?></h1>
                <p style="margin: 0.2rem 0 0; color: var(--admin-muted); font-size: 0.88rem;">
                    First-time database, schema, and seed setup
                </p>
            </div>
            <button type="button" class="admin-btn" data-color-mode-toggle>Dark Mode</button>
        </header>

        <main id="main-content" tabindex="-1">
            <?= $content ?>
        </main>
    </div>

    <script src="/assets/js/app.js" defer></script>
</body>
</html>
