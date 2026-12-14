<?php

declare(strict_types=1);

use App\Core\View;
?>
<section class="admin-grid" aria-label="Dashboard overview">
    <article class="admin-card">
        <h2>Posts</h2>
        <p>
            <strong><?= View::e((string) ($postCount ?? 0)) ?></strong> total
            &middot; <?= View::e((string) ($publishedCount ?? 0)) ?> published
            &middot; <?= View::e((string) ($draftCount ?? 0)) ?> draft
        </p>
        <p>
            <?= View::e((string) ($categoryCount ?? 0)) ?> categories
            &middot; <?= View::e((string) ($mediaCount ?? 0)) ?> media
            &middot; editor: <code><?= View::e((string) ($editorMode ?? 'markdown')) ?></code>
        </p>
        <footer class="admin-btn-group">
            <a class="admin-btn admin-btn-primary admin-btn-icon" href="/admin/posts/create" title="New Post" aria-label="New Post">
                <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            </a>
            <a class="admin-btn admin-btn-icon" href="/admin/posts" title="All Posts" aria-label="All Posts">
                <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6v20h12V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/></svg>
            </a>
        </footer>
    </article>

    <article class="admin-card">
        <h2>Active Frontend Theme</h2>
        <p><strong><?= View::e($activeThemeMeta['name'] ?? $siteTheme) ?></strong> (<code><?= View::e($siteTheme) ?></code>)</p>
        <p><?= View::e($activeThemeMeta['description'] ?? '') ?></p>
        <footer>
            <a class="admin-btn admin-btn-primary admin-btn-icon" href="/admin/settings?tab=blog#themes" title="Manage Themes" aria-label="Manage Themes">
                <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg>
            </a>
        </footer>
    </article>

    <article class="admin-card">
        <h2>Preferences</h2>
        <p>Toggle between Markdown and Rich Text editing for blog content and sub-content.</p>
        <footer>
            <a class="admin-btn admin-btn-icon" href="/admin/settings" title="Open Settings" aria-label="Open Settings">
                <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            </a>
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
