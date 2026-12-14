<?php

declare(strict_types=1);

use App\Core\Security;
use App\Core\View;
use App\Model\Post;

$pages = $pages ?? [];
$search = (string) ($search ?? '');
$status = (string) ($status ?? '');
$pluginCfg = $pluginCfg ?? [];
$flashOk = $flashOk ?? null;
$flashError = $flashError ?? null;
$activeTab = ($activeTab ?? 'pages') === 'settings' ? 'settings' : 'pages';

$tabs = [
    'pages'    => 'Pages',
    'settings' => 'Settings',
];
?>
<div class="admin-tabs-shell" data-settings-tabs>
    <nav class="admin-tabs" role="tablist" aria-label="Pages sections">
        <?php foreach ($tabs as $key => $label): ?>
            <?php $isSelected = ($activeTab === $key); ?>
            <button
                type="button"
                id="tab-btn-<?= View::e($key) ?>"
                class="admin-tab<?= $isSelected ? ' is-active' : '' ?>"
                role="tab"
                aria-selected="<?= $isSelected ? 'true' : 'false' ?>"
                aria-controls="tab-panel-<?= View::e($key) ?>"
                tabindex="<?= $isSelected ? '0' : '-1' ?>"
                data-tab-target="<?= View::e($key) ?>"
            ><?= View::e($label) ?></button>
        <?php endforeach; ?>
    </nav>

    <section
        id="tab-panel-pages"
        role="tabpanel"
        aria-labelledby="tab-btn-pages"
        data-tab-panel="pages"
        <?= $activeTab !== 'pages' ? 'hidden' : '' ?>
    >
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; gap: 0.75rem; flex-wrap: wrap;">
            <form method="get" action="/admin/pages" style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap; margin: 0;">
                <input
                    class="admin-input"
                    type="search"
                    name="q"
                    value="<?= View::e($search) ?>"
                    placeholder="Search pages..."
                    aria-label="Search pages"
                    style="width: 220px;"
                >
                <select class="admin-select" name="status" aria-label="Filter by status" style="width: auto;">
                    <option value="">All statuses</option>
                    <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>Published</option>
                    <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                </select>
                <button type="submit" class="admin-btn">Filter</button>
                <?php if ($search !== '' || $status !== ''): ?>
                    <a class="admin-btn" href="/admin/pages">Clear</a>
                <?php endif; ?>
            </form>

            <a class="admin-btn admin-btn-primary" href="/admin/pages/create">New Page</a>
        </header>

        <?php if (is_string($flashOk) && $flashOk !== ''): ?>
            <aside class="admin-alert admin-alert-success" role="status" style="margin-bottom: 1rem;">
                <?= View::e($flashOk) ?>
            </aside>
        <?php endif; ?>

        <?php if (is_string($flashError) && $flashError !== ''): ?>
            <aside class="admin-alert admin-alert-error" role="alert" style="margin-bottom: 1rem;">
                <?= View::e($flashError) ?>
            </aside>
        <?php endif; ?>

        <?php if ($pages === []): ?>
            <section class="admin-card" role="status">
                <?php if ($search !== '' || $status !== ''): ?>
                    <p style="margin: 0;">No pages match your current filter. <a href="/admin/pages">Reset filters</a>.</p>
                <?php else: ?>
                    <p style="margin: 0;">No custom pages yet. Click <strong>New Page</strong> to create one.</p>
                <?php endif; ?>
            </section>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <caption class="sr-only">Custom pages</caption>
                    <thead>
                        <tr>
                            <th scope="col">Title &amp; URL</th>
                            <th scope="col">Editor</th>
                            <th scope="col">Status</th>
                            <th scope="col">Navigation</th>
                            <th scope="col">Updated</th>
                            <th scope="col" style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pages as $p): ?>
                            <?php
                            $pid = (int) ($p['id'] ?? 0);
                            $slug = (string) ($p['slug'] ?? '');
                            $depth = max(0, min(4, (int) ($p['depth'] ?? 0)));
                            $isPub = ($p['status'] ?? 'draft') === 'published';
                            $format = ($p['content_format'] ?? 'markdown') === 'richtext' ? 'Rich Text' : 'Markdown';
                            $inNav = !empty($p['show_in_nav']);
                            $updated = Post::formatTimestamp((string) ($p['updated_at'] ?? ''));
                            ?>
                            <tr>
                                <td style="<?= $depth > 0 ? 'padding-left: ' . View::e((string) (0.75 + $depth * 1.25)) . 'rem;' : '' ?>">
                                    <?php if ($depth > 0): ?>
                                        <span style="color: var(--admin-muted); margin-right: 0.25rem;" aria-hidden="true">↳</span>
                                    <?php endif; ?>
                                    <strong><?= View::e((string) ($p['title'] ?? '')) ?></strong>
                                    <div style="font-size: 0.78rem; color: var(--admin-muted);">
                                        <code>/p/<?= View::e($slug) ?></code>
                                    </div>
                                </td>
                                <td><span class="admin-badge"><?= View::e($format) ?></span></td>
                                <td>
                                    <span class="admin-badge"><?= View::e($isPub ? 'Published' : 'Draft') ?></span>
                                </td>
                                <td>
                                    <?php if ($inNav): ?>
                                        <span class="admin-badge">In Nav (#<?= View::e((string) ($p['nav_order'] ?? 0)) ?>)</span>
                                    <?php else: ?>
                                        <span style="color: var(--admin-muted); font-size: 0.82rem;">Hidden</span>
                                    <?php endif; ?>
                                </td>
                                <td style="white-space: nowrap; font-size: 0.82rem; color: var(--admin-muted);">
                                    <?= View::e($updated) ?>
                                </td>
                                <td style="text-align: right;">
                                    <div class="admin-btn-group" style="justify-content: flex-end;">
                                        <a
                                            class="admin-btn admin-btn-icon"
                                            href="/p/<?= View::e(rawurlencode($slug)) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            title="<?= $isPub ? 'View page' : 'Preview draft page' ?>"
                                            aria-label="<?= $isPub ? 'View page' : 'Preview draft page' ?>"
                                        >
                                            <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </a>
                                        <a
                                            class="admin-btn admin-btn-icon"
                                            href="/admin/pages/<?= View::e((string) $pid) ?>/edit"
                                            title="Edit page"
                                            aria-label="Edit page"
                                        >
                                            <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                        </a>
                                        <form method="post" action="/admin/pages/<?= View::e((string) $pid) ?>/delete" style="margin: 0; display: inline;">
                                            <?= Security::csrfField() ?>
                                            <button
                                                type="submit"
                                                class="admin-btn admin-btn-icon admin-btn-danger"
                                                data-confirm="Delete this page permanently?"
                                                title="Delete page"
                                                aria-label="Delete page"
                                            >
                                                <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section
        id="tab-panel-settings"
        role="tabpanel"
        aria-labelledby="tab-btn-settings"
        data-tab-panel="settings"
        <?= $activeTab !== 'settings' ? 'hidden' : '' ?>
    >
        <?php if (!empty($saved)): ?>
            <aside class="admin-alert admin-alert-success" role="status" style="margin-bottom: 1rem;">
                Pages plugin settings saved.
            </aside>
        <?php endif; ?>

        <section class="admin-card" aria-label="Pages plugin settings">
            <h2 style="margin-top: 0;">Pages Settings</h2>
            <form class="admin-form" method="post" action="/admin/pages/settings">
                <?= Security::csrfField() ?>

                <label class="admin-field">
                    <span>Default Editor for New Pages</span>
                    <select class="admin-select" name="default_editor_mode">
                        <option value="markdown" <?= (($pluginCfg['default_editor_mode'] ?? 'markdown') === 'markdown') ? 'selected' : '' ?>>Markdown</option>
                        <option value="richtext" <?= (($pluginCfg['default_editor_mode'] ?? 'markdown') === 'richtext') ? 'selected' : '' ?>>Rich Text (WYSIWYG)</option>
                    </select>
                    <small style="color: var(--admin-muted);">You can still toggle between Markdown and Rich Text when creating or editing any individual page.</small>
                </label>

                <label style="display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                    <input type="checkbox" name="show_on_dashboard" value="1" <?= !empty($pluginCfg['show_on_dashboard']) ? 'checked' : '' ?>>
                    <span>Show Pages summary widget on Admin Dashboard</span>
                </label>

                <label style="display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                    <input type="checkbox" name="show_updated_at" value="1" <?= !empty($pluginCfg['show_updated_at']) ? 'checked' : '' ?>>
                    <span>Display last updated timestamp on public pages</span>
                </label>

                <footer style="margin-top: 0.5rem;">
                    <button type="submit" class="admin-btn admin-btn-primary">Save Settings</button>
                </footer>
            </form>
        </section>
    </section>
</div>
