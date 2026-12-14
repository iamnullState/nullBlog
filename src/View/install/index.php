<?php

declare(strict_types=1);

use App\Core\Security;
use App\Core\View;

$old = $old ?? [];
$errors = $errors ?? [];
?>
<section class="admin-card" aria-label="Installation form">
    <?php if ($errors !== []): ?>
        <div class="admin-alert admin-alert-error" role="alert">
            <strong>Please fix the following:</strong>
            <ul style="margin: 0.4rem 0 0 1.2rem; padding: 0;">
                <?php foreach ($errors as $err): ?>
                    <li><?= View::e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form class="admin-form" method="post" action="/install">
        <?= Security::csrfField() ?>

        <h2>1. Database Connection (PDO)</h2>

        <label class="admin-field">
            <span>Database Host</span>
            <input class="admin-input" type="text" name="db_host" value="<?= View::e($old['db_host'] ?? 'db') ?>" required>
        </label>

        <label class="admin-field">
            <span>Database Port</span>
            <input class="admin-input" type="number" name="db_port" min="1" max="65535" value="<?= View::e($old['db_port'] ?? '3306') ?>" required>
        </label>

        <label class="admin-field">
            <span>Database Name</span>
            <input class="admin-input" type="text" name="db_name" value="<?= View::e($old['db_name'] ?? 'db') ?>" required>
        </label>

        <label class="admin-field">
            <span>Database User</span>
            <input class="admin-input" type="text" name="db_user" value="<?= View::e($old['db_user'] ?? 'db') ?>" required>
        </label>

        <label class="admin-field">
            <span>Database Password</span>
            <input class="admin-input" type="password" name="db_pass" autocomplete="off">
        </label>

        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem;">
            <input type="checkbox" name="create_db" value="1" <?= !empty($old['create_db']) ? 'checked' : '' ?>>
            <span>Create database if it does not exist</span>
        </label>

        <hr style="border: 0; border-top: 1px solid var(--admin-border); margin: 0.5rem 0;">

        <h2>2. Site &amp; Admin Account</h2>

        <label class="admin-field">
            <span>Site Name</span>
            <input class="admin-input" type="text" name="site_name" value="<?= View::e($old['site_name'] ?? 'nullBlog') ?>" required>
        </label>

        <label class="admin-field">
            <span>Admin Username</span>
            <input class="admin-input" type="text" name="admin_user" value="<?= View::e($old['admin_user'] ?? '') ?>" autocomplete="username" required>
        </label>

        <label class="admin-field">
            <span>Admin Email</span>
            <input class="admin-input" type="email" name="admin_email" value="<?= View::e($old['admin_email'] ?? '') ?>" autocomplete="email" required>
        </label>

        <label class="admin-field">
            <span>Admin Password (min 12 characters)</span>
            <input class="admin-input" type="password" name="admin_pass" minlength="12" autocomplete="new-password" required>
        </label>

        <label class="admin-field">
            <span>Confirm Admin Password</span>
            <input class="admin-input" type="password" name="admin_pass_confirm" minlength="12" autocomplete="new-password" required>
        </label>

        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem;">
            <input type="checkbox" name="seed_sample" value="1" <?= !empty($old['seed_sample']) ? 'checked' : '' ?>>
            <span>Seed sample blog posts</span>
        </label>

        <div style="margin-top: 0.5rem;">
            <button type="submit" class="admin-btn admin-btn-primary">Run Installation</button>
        </div>
    </form>
</section>
