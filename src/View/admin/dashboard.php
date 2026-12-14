<?php

declare(strict_types=1);

use App\Core\View;
?>
<section class="admin-grid" aria-label="Dashboard overview">
    <article class="admin-card">
        <h2>Posts</h2>
        <p><?= View::e((string) ($postCount ?? 0)) ?> post(s) in database.</p>
        <p>Editor preference: <code><?= View::e((string) ($editorMode ?? 'markdown')) ?></code></p>
        <footer style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <a class="admin-btn admin-btn-primary" href="/admin/posts/create">New Post</a>
            <a class="admin-btn" href="/admin/posts">All Posts</a>
        </footer>
    </article>

    <article class="admin-card">
        <h2>Active Frontend Theme</h2>
        <p><strong><?= View::e($activeThemeMeta['name'] ?? $siteTheme) ?></strong> (<code><?= View::e($siteTheme) ?></code>)</p>
        <p><?= View::e($activeThemeMeta['description'] ?? '') ?></p>
        <footer>
            <a class="admin-btn admin-btn-primary" href="/admin/settings?tab=blog#themes">Manage Themes</a>
        </footer>
    </article>

    <article class="admin-card">
        <h2>Preferences</h2>
        <p>Toggle between Markdown and Rich Text editing for blog content and sub-content.</p>
        <footer>
            <a class="admin-btn" href="/admin/settings">Open Settings</a>
        </footer>
    </article>

    <?php foreach ($pluginWidgets ?? [] as $widget): ?>
        <?php if (!is_array($widget) || empty($widget['title'])) { continue; } ?>
        <article class="admin-card">
            <h2><?= View::e((string) $widget['title']) ?></h2>
            <?php if (!empty($widget['summary'])): ?>
                <p><?= View::e((string) $widget['summary']) ?></p>
            <?php endif; ?>
            <?php if (!empty($widget['meta'])): ?>
                <p><?= View::e((string) $widget['meta']) ?></p>
            <?php endif; ?>
            <?php if (!empty($widget['actions']) && is_array($widget['actions'])): ?>
                <footer style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                    <?php foreach ($widget['actions'] as $action): ?>
                        <?php if (!empty($action['href']) && !empty($action['label'])): ?>
                            <a
                                class="admin-btn<?= !empty($action['primary']) ? ' admin-btn-primary' : '' ?>"
                                href="<?= View::e((string) $action['href']) ?>"
                            ><?= View::e((string) $action['label']) ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </footer>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
