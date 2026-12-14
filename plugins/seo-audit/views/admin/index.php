<?php

declare(strict_types=1);

use App\Core\Security;
use App\Core\View;
use App\Model\Post;

$results = $results ?? [];
$pluginCfg = $pluginCfg ?? [];
$activeTab = ($activeTab ?? 'audit') === 'settings' ? 'settings' : 'audit';

$tabs = [
    'audit'    => 'Audit Results',
    'settings' => 'Settings',
];
?>
<div class="admin-tabs-shell" data-settings-tabs>
    <nav class="admin-tabs" role="tablist" aria-label="SEO Audit sections">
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
        id="tab-panel-audit"
        role="tabpanel"
        aria-labelledby="tab-btn-audit"
        data-tab-panel="audit"
        <?= $activeTab !== 'audit' ? 'hidden' : '' ?>
    >
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; gap: 1rem; flex-wrap: wrap;">
            <p style="margin: 0; color: var(--admin-muted);">
                Audits post titles, sub-content summaries, word counts, and featured media.
            </p>
            <form method="post" action="/admin/seo-audit/run" style="margin: 0;">
                <?= Security::csrfField() ?>
                <button type="submit" class="admin-btn admin-btn-primary">Run Audit on All Posts</button>
            </form>
        </header>

        <?php if (!empty($audited)): ?>
            <aside class="admin-alert admin-alert-success" role="status" style="margin-bottom: 1rem;">
                SEO audit completed for all posts.
            </aside>
        <?php endif; ?>

        <?php if ($results === []): ?>
            <section class="admin-card" role="status">
                <p>No audit results yet. Click <strong>Run Audit on All Posts</strong> or save a post.</p>
            </section>
        <?php else: ?>
            <table class="admin-table">
                <caption class="sr-only">Post SEO audit scores and issues</caption>
                <thead>
                    <tr>
                        <th scope="col">Post</th>
                        <th scope="col">Score</th>
                        <th scope="col">Findings</th>
                        <th scope="col">Audited (24h)</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $row): ?>
                        <?php $ts = Post::formatTimestamp((string) ($row['audited_at'] ?? '')); ?>
                        <tr>
                            <td><strong><?= View::e((string) ($row['title'] ?? '')) ?></strong></td>
                            <td><span class="admin-badge"><?= View::e((string) ($row['score'] ?? 0)) ?> / 100</span></td>
                            <td style="font-size: 0.85rem;"><?= View::e((string) ($row['issues'] ?? '')) ?></td>
                            <td style="font-size: 0.82rem; white-space: nowrap;">
                                <time datetime="<?= View::e($ts) ?>"><?= View::e($ts) ?></time>
                            </td>
                            <td>
                                <a class="admin-btn admin-btn-sm" href="/admin/posts/<?= View::e((string) ($row['post_id'] ?? 0)) ?>/edit">Edit</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section
        id="tab-panel-settings"
        class="admin-card"
        role="tabpanel"
        aria-labelledby="tab-btn-settings"
        data-tab-panel="settings"
        <?= $activeTab !== 'settings' ? 'hidden' : '' ?>
        style="max-width: 640px;"
    >
        <h2>SEO Audit Settings</h2>

        <?php if (!empty($saved)): ?>
            <aside class="admin-alert admin-alert-success" role="status">SEO Audit settings saved.</aside>
        <?php endif; ?>

        <form class="admin-form" method="post" action="/admin/seo-audit/settings">
            <?= Security::csrfField() ?>

            <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem; cursor: pointer;">
                <input type="checkbox" name="show_on_dashboard" value="1" <?= !empty($pluginCfg['show_on_dashboard']) ? 'checked' : '' ?>>
                <span>Display widget on Admin Dashboard</span>
            </label>

            <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem; cursor: pointer;">
                <input type="checkbox" name="auto_audit" value="1" <?= !empty($pluginCfg['auto_audit']) ? 'checked' : '' ?>>
                <span>Automatically run SEO audit when a post is saved</span>
            </label>

            <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem; cursor: pointer;">
                <input type="checkbox" name="require_featured" value="1" <?= !empty($pluginCfg['require_featured']) ? 'checked' : '' ?>>
                <span>Require a featured image for full score</span>
            </label>

            <div class="admin-grid">
                <label class="admin-field">
                    <span>Minimum Title Length</span>
                    <input class="admin-input" type="number" name="min_title_len" min="1" max="200" value="<?= View::e((string) ($pluginCfg['min_title_len'] ?? 15)) ?>" required>
                </label>

                <label class="admin-field">
                    <span>Maximum Title Length</span>
                    <input class="admin-input" type="number" name="max_title_len" min="10" max="255" value="<?= View::e((string) ($pluginCfg['max_title_len'] ?? 65)) ?>" required>
                </label>

                <label class="admin-field">
                    <span>Max Sub-Content Length</span>
                    <input class="admin-input" type="number" name="max_sub_content_len" min="20" max="1000" value="<?= View::e((string) ($pluginCfg['max_sub_content_len'] ?? 160)) ?>" required>
                </label>

                <label class="admin-field">
                    <span>Minimum Word Count</span>
                    <input class="admin-input" type="number" name="min_word_count" min="1" max="10000" value="<?= View::e((string) ($pluginCfg['min_word_count'] ?? 100)) ?>" required>
                </label>
            </div>

            <footer>
                <button type="submit" class="admin-btn admin-btn-primary">Save Settings</button>
            </footer>
        </form>
    </section>
</div>
