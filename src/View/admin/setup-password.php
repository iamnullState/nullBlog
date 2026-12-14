<?php

declare(strict_types=1);

use App\Core\Password;
use App\Core\Security;
use App\Core\View;

$errors = $errors ?? [];
$old = $old ?? [];
?>
<section class="admin-card" aria-labelledby="setup-pw-heading" style="width: 100%; max-width: 460px;">
    <h1 id="setup-pw-heading" style="margin: 0; font-size: 1.25rem;">Create Admin Password</h1>
    <p style="margin: 0; font-size: 0.88rem; color: var(--admin-muted);">
        Your <code>APP_KEY</code> is active. Create an OWASP-compliant admin password protected with
        <code>APP_KEY</code> HMAC-SHA256 peppering and Argon2id.
    </p>

    <?php if ($errors !== []): ?>
        <aside class="admin-alert admin-alert-error" role="alert">
            <strong>Please fix the following:</strong>
            <ul style="margin: 0.4rem 0 0 1.2rem; padding: 0;">
                <?php foreach ($errors as $err): ?>
                    <li><?= View::e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </aside>
    <?php endif; ?>

    <form class="admin-form" method="post" action="/admin/setup-password">
        <?= Security::csrfField() ?>

        <label class="admin-field">
            <span>Admin Username</span>
            <input
                class="admin-input"
                type="text"
                name="username"
                autocomplete="username"
                maxlength="50"
                value="<?= View::e((string) ($old['username'] ?? '')) ?>"
                required
            >
        </label>

        <label class="admin-field">
            <span>Admin Email (optional)</span>
            <input
                class="admin-input"
                type="email"
                name="email"
                autocomplete="email"
                maxlength="255"
                value="<?= View::e((string) ($old['email'] ?? '')) ?>"
                placeholder="admin@example.com"
            >
        </label>

        <label class="admin-field">
            <span>New Password</span>
            <input
                class="admin-input"
                type="password"
                name="password"
                autocomplete="new-password"
                minlength="<?= View::e((string) Password::MIN_LENGTH) ?>"
                maxlength="<?= View::e((string) Password::MAX_LENGTH) ?>"
                required
            >
        </label>

        <label class="admin-field">
            <span>Confirm Password</span>
            <input
                class="admin-input"
                type="password"
                name="password_confirm"
                autocomplete="new-password"
                minlength="<?= View::e((string) Password::MIN_LENGTH) ?>"
                maxlength="<?= View::e((string) Password::MAX_LENGTH) ?>"
                required
            >
        </label>

        <aside style="font-size: 0.8rem; color: var(--admin-muted); border: 1px solid var(--admin-border); padding: 0.65rem 0.8rem;">
            <strong>OWASP Password Requirements:</strong>
            <ul style="margin: 0.35rem 0 0 1.15rem; padding: 0;">
                <li><?= View::e((string) Password::MIN_LENGTH) ?>–<?= View::e((string) Password::MAX_LENGTH) ?> characters</li>
                <li>At least 3 of: lowercase, uppercase, numbers, symbols</li>
                <li>No 4+ repeated characters, common passwords, or your username/email</li>
            </ul>
        </aside>

        <div>
            <button type="submit" class="admin-btn admin-btn-primary">Create Admin Password</button>
        </div>
    </form>
</section>
