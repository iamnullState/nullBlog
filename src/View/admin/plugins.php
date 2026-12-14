<?php

declare(strict_types=1);

use App\Core\Security;
use App\Core\View;
use App\Model\Post;

$plugins = $plugins ?? [];
?>
<header style="margin-bottom: 1rem;">
    <p style="margin: 0; color: var(--admin-muted);">
        Plugins are discovered from <code>plugins/&lt;slug&gt;/plugin.json</code>. Installing applies each plugin's PDO tables and setup.
    </p>
</header>

<?php if (!empty($error)): ?>
    <aside class="admin-alert admin-alert-error" role="alert" style="margin-bottom: 1rem;"><?= View::e($error) ?></aside>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <aside class="admin-alert admin-alert-success" role="status" style="margin-bottom: 1rem;"><?= View::e($success) ?></aside>
<?php endif; ?>

<?php if ($plugins === []): ?>
    <section class="admin-card" role="status">
        <p>No plugins found in <code>plugins/</code>.</p>
    </section>
<?php else: ?>
    <section class="admin-grid" aria-label="Discovered plugins">
        <?php foreach ($plugins as $slug => $plugin): ?>
            <?php
            $status = (string) ($plugin['status'] ?? 'not_installed');
            $installedAt = Post::formatTimestamp((string) ($plugin['installed_at'] ?? ''));
            $statusLabel = match ($status) {
                'active'   => 'Active',
                'inactive' => 'Inactive',
                default    => 'Not Installed',
            };
            ?>
            <article class="admin-card">
                <header style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                    <h2><?= View::e((string) ($plugin['name'] ?? $slug)) ?></h2>
                    <span class="admin-badge"><?= View::e($statusLabel) ?></span>
                </header>

                <p><?= View::e((string) ($plugin['description'] ?? '')) ?></p>

                <p style="font-size: 0.8rem;">
                    Slug: <code><?= View::e((string) $slug) ?></code>
                    &middot; v<?= View::e((string) ($plugin['version'] ?? '1.0.0')) ?>
                    <?php if (!empty($plugin['author'])): ?>
                        &middot; by <?= View::e((string) $plugin['author']) ?>
                    <?php endif; ?>
                </p>

                <?php if ($installedAt !== ''): ?>
                    <p style="font-size: 0.78rem;">
                        Installed: <time datetime="<?= View::e($installedAt) ?>"><?= View::e($installedAt) ?></time>
                    </p>
                <?php endif; ?>

                <footer style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                    <?php if ($status === 'not_installed'): ?>
                        <form method="post" action="/admin/plugins/<?= View::e((string) $slug) ?>/install">
                            <?= Security::csrfField() ?>
                            <button type="submit" class="admin-btn admin-btn-primary admin-btn-sm">Install</button>
                        </form>
                    <?php elseif ($status === 'inactive'): ?>
                        <form method="post" action="/admin/plugins/<?= View::e((string) $slug) ?>/activate">
                            <?= Security::csrfField() ?>
                            <button type="submit" class="admin-btn admin-btn-primary admin-btn-sm">Activate</button>
                        </form>
                        <form method="post" action="/admin/plugins/<?= View::e((string) $slug) ?>/uninstall">
                            <?= Security::csrfField() ?>
                            <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm">Uninstall</button>
                        </form>
                    <?php else: ?>
                        <form method="post" action="/admin/plugins/<?= View::e((string) $slug) ?>/deactivate">
                            <?= Security::csrfField() ?>
                            <button type="submit" class="admin-btn admin-btn-sm">Deactivate</button>
                        </form>
                        <form method="post" action="/admin/plugins/<?= View::e((string) $slug) ?>/uninstall">
                            <?= Security::csrfField() ?>
                            <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm">Uninstall</button>
                        </form>
                    <?php endif; ?>
                </footer>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
