<?php

declare(strict_types=1);

use App\Core\Security;
use App\Core\View;
?>
<section class="admin-card" aria-labelledby="login-heading" style="width: 100%; max-width: 400px;">
    <h1 id="login-heading" style="margin: 0; font-size: 1.25rem;">Sign In</h1>

    <?php if (!empty($error)): ?>
        <aside class="admin-alert admin-alert-error" role="alert"><?= View::e($error) ?></aside>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <aside class="admin-alert admin-alert-success" role="status"><?= View::e($success) ?></aside>
    <?php endif; ?>

    <?php if (empty($configured)): ?>
        <p>
            Admin credentials are not configured yet.
        </p>
        <p>
            <a class="admin-btn admin-btn-primary" href="/admin/setup-password">Create Admin Password</a>
        </p>
    <?php else: ?>
        <form class="admin-form" method="post" action="/admin/login">
            <?= Security::csrfField() ?>

            <label class="admin-field">
                <span>Username</span>
                <input class="admin-input" type="text" name="username" autocomplete="username" required>
            </label>

            <label class="admin-field">
                <span>Password</span>
                <input class="admin-input" type="password" name="password" autocomplete="current-password" required>
            </label>

            <div>
                <button type="submit" class="admin-btn admin-btn-primary">Sign In</button>
            </div>
        </form>
    <?php endif; ?>
</section>
