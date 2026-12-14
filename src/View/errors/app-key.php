<?php

declare(strict_types=1);

use App\Core\Security;
use App\Core\View;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>APP_KEY Required | nullBlog</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
    <main style="min-height: 100vh; display: flex; flex-direction: column; justify-content: center; align-items: center; padding: 1.5rem;">
        <section class="admin-card" style="width: 100%; max-width: 540px;" role="alert">
            <h1 style="margin: 0; font-size: 1.3rem;">Application Key Required</h1>
            <p style="margin: 0;">
                <code>APP_KEY</code> is missing or invalid in <code>.env</code>. nullBlog requires a 256-bit
                application key during boot to protect admin password hashes.
            </p>
            <p style="margin: 0;">Generate and write a key from your project root:</p>
            <pre style="margin: 0; padding: 0.75rem; border: 1px solid var(--admin-border); overflow-x: auto;"><code>php bin/app-key.php --write</code></pre>
            <p style="margin: 0; font-size: 0.85rem; color: var(--admin-muted);">
                Or using DDEV: <code>ddev php bin/app-key.php --write</code>. Once <code>APP_KEY</code> is set in
                <code>.env</code>, reload this page to continue to admin password setup.
            </p>
        </section>
    </main>
</body>
</html>
