<?php

declare(strict_types=1);

use App\Core\Security;
use App\Core\View;
use App\Model\Post;

$settings = $settings ?? [];
$errors = $errors ?? [];
$categories = $categories ?? [];
$catErrors = $catErrors ?? [];
$themes = $themes ?? [];
$siteTheme = (string) ($siteTheme ?? 'default');
$plugins = $plugins ?? [];
$activeTab = in_array($activeTab ?? 'blog', ['blog', 'profile', 'policies', 'categories', 'plugins'], true)
    ? $activeTab
    : 'blog';
$homeView = ($settings['home_view'] ?? 'landing') === 'posts' ? 'posts' : 'landing';
$editorMode = ($settings['editor_mode'] ?? 'markdown') === 'richtext' ? 'richtext' : 'markdown';
$avatarPath = (string) ($settings['admin_avatar'] ?? '');

$tabs = [
    'blog'       => 'Blog',
    'profile'    => 'Admin Profile',
    'policies'   => 'Policies',
    'categories' => 'Categories',
    'plugins'    => 'Plugins',
];
?>
<div class="admin-tabs-shell" data-settings-tabs style="max-width: 740px;">
    <nav class="admin-tabs" role="tablist" aria-label="Settings sections">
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

    <?php if ($errors !== []): ?>
        <aside class="admin-alert admin-alert-error" role="alert" style="margin-bottom: 1rem;">
            <strong>Please fix the following:</strong>
            <ul style="margin: 0.4rem 0 0 1.2rem; padding: 0;">
                <?php foreach ($errors as $err): ?>
                    <li><?= View::e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </aside>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <aside class="admin-alert admin-alert-success" role="status" style="margin-bottom: 1rem;"><?= View::e($success) ?></aside>
    <?php endif; ?>

    <form class="admin-form" method="post" action="/admin/settings" enctype="multipart/form-data">
        <?= Security::csrfField() ?>
        <input type="hidden" name="active_tab" data-active-tab-input value="<?= View::e(in_array($activeTab, ['blog', 'profile', 'policies'], true) ? $activeTab : 'blog') ?>">

        <section
            id="tab-panel-blog"
            class="admin-card"
            role="tabpanel"
            aria-labelledby="tab-btn-blog"
            data-tab-panel="blog"
            <?= $activeTab !== 'blog' ? 'hidden' : '' ?>
        >
            <h2>Blog Settings</h2>

            <label class="admin-field">
                <span>Blog Name (displayed in <code>.site-brand</code>)</span>
                <input class="admin-input" type="text" name="site_name" maxlength="100" value="<?= View::e((string) ($settings['site_name'] ?? 'nullBlog')) ?>" required>
            </label>

            <label class="admin-field">
                <span>Blog Tagline</span>
                <input class="admin-input" type="text" name="site_tagline" maxlength="200" value="<?= View::e((string) ($settings['site_tagline'] ?? '')) ?>" placeholder="Old school blog with a touch of new school.">
            </label>

            <fieldset style="border: 1px solid var(--admin-border); border-radius: 6px; padding: 1rem; margin: 0;">
                <legend style="padding: 0 0.4rem; font-size: 0.9rem; font-weight: 600;">Default Home Route (<code>/</code>)</legend>

                <label style="display: flex; align-items: flex-start; gap: 0.6rem; margin-bottom: 0.75rem; cursor: pointer;">
                    <input type="radio" name="home_view" value="landing" <?= $homeView === 'landing' ? 'checked' : '' ?> style="margin-top: 0.25rem;">
                    <span>
                        <strong>Static Landing Page</strong><br>
                        <small style="color: var(--admin-muted);">Displays the manually editable static template at <code>src/View/home/landing.php</code>.</small>
                    </span>
                </label>

                <label style="display: flex; align-items: flex-start; gap: 0.6rem; cursor: pointer;">
                    <input type="radio" name="home_view" value="posts" <?= $homeView === 'posts' ? 'checked' : '' ?> style="margin-top: 0.25rem;">
                    <span>
                        <strong>Blog Post Listings</strong><br>
                        <small style="color: var(--admin-muted);">Displays the published blog post listing directly on the home route.</small>
                    </span>
                </label>
            </fieldset>

            <fieldset style="border: 1px solid var(--admin-border); border-radius: 6px; padding: 1rem; margin: 0;">
                <legend style="padding: 0 0.4rem; font-size: 0.9rem; font-weight: 600;">Blog Content &amp; Sub-Content Editor</legend>

                <label style="display: flex; align-items: flex-start; gap: 0.6rem; margin-bottom: 0.75rem; cursor: pointer;">
                    <input type="radio" name="editor_mode" value="markdown" <?= $editorMode === 'markdown' ? 'checked' : '' ?> style="margin-top: 0.25rem;">
                    <span>
                        <strong>Markdown</strong><br>
                        <small style="color: var(--admin-muted);">Write content and sub-content in plain Markdown with quick formatting helpers.</small>
                    </span>
                </label>

                <label style="display: flex; align-items: flex-start; gap: 0.6rem; cursor: pointer;">
                    <input type="radio" name="editor_mode" value="richtext" <?= $editorMode === 'richtext' ? 'checked' : '' ?> style="margin-top: 0.25rem;">
                    <span>
                        <strong>Rich Text</strong><br>
                        <small style="color: var(--admin-muted);">WYSIWYG rich-text editor for content and sub-content with OWASP HTML sanitization.</small>
                    </span>
                </label>
            </fieldset>

            <hr class="offcanvas-divider">

            <fieldset id="themes" style="border: 1px solid var(--admin-border); border-radius: 6px; padding: 1rem; margin: 0;">
                <legend style="padding: 0 0.4rem; font-size: 0.9rem; font-weight: 600;">Frontend Theme</legend>
                <p style="margin: 0 0 0.85rem; font-size: 0.85rem; color: var(--admin-muted);">
                    Themes style the public frontend and can override templates in <code>themes/&lt;slug&gt;/views/</code>. The Admin UI stays static.
                </p>

                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                    <?php foreach ($themes as $slug => $meta): ?>
                        <?php $isActive = ($slug === $siteTheme); ?>
                        <label style="display: flex; align-items: flex-start; gap: 0.6rem; cursor: pointer; padding: 0.65rem; border: 1px solid <?= $isActive ? 'var(--admin-accent)' : 'var(--admin-border)' ?>; border-radius: 6px; background: var(--admin-bg);">
                            <input type="radio" name="site_theme" value="<?= View::e((string) $slug) ?>" <?= $isActive ? 'checked' : '' ?> style="margin-top: 0.25rem;">
                            <span style="flex: 1;">
                                <span style="display: inline-flex; align-items: center; gap: 0.5rem;">
                                    <strong><?= View::e((string) ($meta['name'] ?? $slug)) ?></strong>
                                    <?php if ($isActive): ?>
                                        <span class="admin-badge">Active</span>
                                    <?php endif; ?>
                                </span><br>
                                <small style="color: var(--admin-muted);"><?= View::e((string) ($meta['description'] ?? '')) ?></small><br>
                                <small style="color: var(--admin-muted);">Slug: <code><?= View::e((string) $slug) ?></code> &middot; v<?= View::e((string) ($meta['version'] ?? '1.0.0')) ?></small>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <hr class="offcanvas-divider">

            <fieldset style="border: 1px solid var(--admin-border); border-radius: 6px; padding: 1rem; margin: 0;">
                <legend style="padding: 0 0.4rem; font-size: 0.9rem; font-weight: 600;">Color Mode</legend>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
                    <p style="margin: 0; font-size: 0.85rem; color: var(--admin-muted);">
                        Switch between Light and Dark mode for the blog and admin interface.
                    </p>
                    <button type="button" class="admin-btn" data-color-mode-toggle>Dark Mode</button>
                </div>
            </fieldset>

            <footer>
                <button type="submit" class="admin-btn admin-btn-primary">Save Settings</button>
            </footer>
        </section>

        <section
            id="tab-panel-profile"
            class="admin-card"
            role="tabpanel"
            aria-labelledby="tab-btn-profile"
            data-tab-panel="profile"
            <?= $activeTab !== 'profile' ? 'hidden' : '' ?>
        >
            <h2>Admin Profile</h2>

            <label class="admin-field">
                <span>Display Username (read-only)</span>
                <input class="admin-input" type="text" value="<?= View::e((string) ($adminUsername ?? '')) ?>" readonly disabled>
            </label>

            <div class="admin-field">
                <span>Admin Avatar (converted to WebP, metadata stripped)</span>
                <?php if ($avatarPath !== ''): ?>
                    <figure style="display: flex; align-items: center; gap: 1rem; margin: 0.35rem 0;">
                        <img
                            src="<?= View::e($avatarPath) ?>"
                            alt="Admin avatar"
                            style="width: 64px; height: 64px; border-radius: 999px; object-fit: cover; border: 1px solid var(--admin-border);"
                        >
                        <figcaption>
                            <label style="display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.85rem; cursor: pointer;">
                                <input type="checkbox" name="remove_avatar" value="1">
                                <span>Remove current avatar</span>
                            </label>
                        </figcaption>
                    </figure>
                <?php endif; ?>
                <input class="admin-input" type="file" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp">
            </div>

            <label class="admin-field">
                <span>Quick About Me</span>
                <textarea class="admin-textarea" style="min-height: 100px;" name="admin_about" maxlength="1000" placeholder="Short bio displayed on the blog..."><?= View::e((string) ($settings['admin_about'] ?? '')) ?></textarea>
            </label>

            <hr class="offcanvas-divider">

            <h3 style="margin: 0; font-size: 1rem;">Social Media</h3>

            <div class="admin-grid">
                <label class="admin-field">
                    <span>GitHub</span>
                    <input class="admin-input" type="url" name="social_github" value="<?= View::e((string) ($settings['social_github'] ?? '')) ?>" placeholder="https://github.com/username">
                </label>

                <label class="admin-field">
                    <span>Bluesky</span>
                    <input class="admin-input" type="url" name="social_bluesky" value="<?= View::e((string) ($settings['social_bluesky'] ?? '')) ?>" placeholder="https://bsky.app/profile/handle">
                </label>

                <label class="admin-field">
                    <span>X</span>
                    <input class="admin-input" type="url" name="social_x" value="<?= View::e((string) ($settings['social_x'] ?? '')) ?>" placeholder="https://x.com/username">
                </label>

                <label class="admin-field">
                    <span>Email</span>
                    <input class="admin-input" type="email" name="social_email" value="<?= View::e((string) ($settings['social_email'] ?? '')) ?>" placeholder="you@example.com">
                </label>

                <label class="admin-field">
                    <span>CodePen</span>
                    <input class="admin-input" type="url" name="social_codepen" value="<?= View::e((string) ($settings['social_codepen'] ?? '')) ?>" placeholder="https://codepen.io/username">
                </label>

                <label class="admin-field">
                    <span>Personal Website</span>
                    <input class="admin-input" type="url" name="social_website" value="<?= View::e((string) ($settings['social_website'] ?? '')) ?>" placeholder="https://example.com">
                </label>
            </div>

            <footer>
                <button type="submit" class="admin-btn admin-btn-primary">Save Profile</button>
            </footer>
        </section>

        <section
            id="tab-panel-policies"
            class="admin-card"
            role="tabpanel"
            aria-labelledby="tab-btn-policies"
            data-tab-panel="policies"
            <?= $activeTab !== 'policies' ? 'hidden' : '' ?>
        >
            <header style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                <h2 style="margin: 0;">Site Policies</h2>
                <a class="admin-btn admin-btn-sm" href="/policies" target="_blank" rel="noopener noreferrer">View Public Page</a>
            </header>

            <p style="font-size: 0.85rem;">
                Posted:
                <?php if (!empty($settings['policy_posted_at'])): ?>
                    <time datetime="<?= View::e((string) $settings['policy_posted_at']) ?>"><?= View::e((string) $settings['policy_posted_at']) ?></time>
                <?php else: ?>
                    <span>Not yet posted</span>
                <?php endif; ?>
                &middot;
                Last Revised:
                <?php if (!empty($settings['policy_revised_at'])): ?>
                    <time datetime="<?= View::e((string) $settings['policy_revised_at']) ?>"><?= View::e((string) $settings['policy_revised_at']) ?></time>
                <?php else: ?>
                    <span>—</span>
                <?php endif; ?>
            </p>

            <label class="admin-field">
                <span>Data &amp; Privacy Policy (Markdown supported)</span>
                <textarea class="admin-textarea" name="policy_data" maxlength="20000" placeholder="Describe what data is collected, stored, or not collected..."><?= View::e((string) ($settings['policy_data'] ?? '')) ?></textarea>
            </label>

            <label class="admin-field">
                <span>Terms of Use (Markdown supported)</span>
                <textarea class="admin-textarea" name="policy_use" maxlength="20000" placeholder="Describe acceptable use, licensing, and content terms..."><?= View::e((string) ($settings['policy_use'] ?? '')) ?></textarea>
            </label>

            <label class="admin-field">
                <span>Contact for Queries (Markdown supported)</span>
                <textarea class="admin-textarea" style="min-height: 100px;" name="policy_contact" maxlength="5000" placeholder="Who to contact regarding data or policy questions (e.g. email or form)..."><?= View::e((string) ($settings['policy_contact'] ?? '')) ?></textarea>
            </label>

            <footer>
                <button type="submit" class="admin-btn admin-btn-primary">Save Policies</button>
            </footer>
        </section>
    </form>

    <section
        id="tab-panel-categories"
        role="tabpanel"
        aria-labelledby="tab-btn-categories"
        data-tab-panel="categories"
        <?= $activeTab !== 'categories' ? 'hidden' : '' ?>
        style="display: flex; flex-direction: column; gap: 1rem;"
    >
        <article class="admin-card">
            <h2>Categories</h2>
            <p>Create, edit, or delete blog categories. Deleting a category unassigns it from posts without deleting the posts.</p>

            <?php if ($catErrors !== []): ?>
                <aside class="admin-alert admin-alert-error" role="alert">
                    <ul style="margin: 0 0 0 1.2rem; padding: 0;">
                        <?php foreach ($catErrors as $err): ?>
                            <li><?= View::e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </aside>
            <?php endif; ?>

            <?php if (!empty($catSuccess)): ?>
                <aside class="admin-alert admin-alert-success" role="status"><?= View::e($catSuccess) ?></aside>
            <?php endif; ?>

            <form class="admin-form" method="post" action="/admin/settings/categories">
                <?= Security::csrfField() ?>

                <div class="admin-grid">
                    <label class="admin-field">
                        <span>Category Name</span>
                        <input class="admin-input" type="text" name="name" maxlength="100" placeholder="e.g. Tutorials" required>
                    </label>

                    <label class="admin-field">
                        <span>Slug (optional)</span>
                        <input class="admin-input" type="text" name="slug" maxlength="120" placeholder="auto-generated if blank">
                    </label>
                </div>

                <label class="admin-field">
                    <span>Description (optional)</span>
                    <input class="admin-input" type="text" name="description" maxlength="500" placeholder="Short description of this category">
                </label>

                <footer>
                    <button type="submit" class="admin-btn admin-btn-primary">Add Category</button>
                </footer>
            </form>
        </article>

        <?php if ($categories === []): ?>
            <section class="admin-card" role="status">
                <p>No categories created yet.</p>
            </section>
        <?php else: ?>
            <?php foreach ($categories as $cat): ?>
                <article class="admin-card">
                    <form class="admin-form" method="post" action="/admin/settings/categories/<?= View::e((string) $cat['id']) ?>">
                        <?= Security::csrfField() ?>

                        <div class="admin-grid">
                            <label class="admin-field">
                                <span>Name</span>
                                <input class="admin-input" type="text" name="name" maxlength="100" value="<?= View::e((string) ($cat['name'] ?? '')) ?>" required>
                            </label>

                            <label class="admin-field">
                                <span>Slug</span>
                                <input class="admin-input" type="text" name="slug" maxlength="120" value="<?= View::e((string) ($cat['slug'] ?? '')) ?>" required>
                            </label>
                        </div>

                        <label class="admin-field">
                            <span>Description</span>
                            <input class="admin-input" type="text" name="description" maxlength="500" value="<?= View::e((string) ($cat['description'] ?? '')) ?>">
                        </label>

                        <footer style="display: flex; gap: 0.5rem; align-items: center;">
                            <button type="submit" class="admin-btn admin-btn-primary admin-btn-sm">Save</button>
                        </footer>
                    </form>

                    <form method="post" action="/admin/settings/categories/<?= View::e((string) $cat['id']) ?>/delete" style="margin-top: -0.25rem;">
                        <?= Security::csrfField() ?>
                        <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm">Delete</button>
                    </form>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <section
        id="tab-panel-plugins"
        role="tabpanel"
        aria-labelledby="tab-btn-plugins"
        data-tab-panel="plugins"
        <?= $activeTab !== 'plugins' ? 'hidden' : '' ?>
        style="display: flex; flex-direction: column; gap: 1rem;"
    >
        <article class="admin-card">
            <h2>Plugins</h2>
            <p>
                Plugins are discovered from <code>plugins/&lt;slug&gt;/plugin.json</code>. Installing applies each plugin's PDO tables and setup.
            </p>

            <?php if (!empty($pluginError)): ?>
                <aside class="admin-alert admin-alert-error" role="alert"><?= View::e($pluginError) ?></aside>
            <?php endif; ?>

            <?php if (!empty($pluginSuccess)): ?>
                <aside class="admin-alert admin-alert-success" role="status"><?= View::e($pluginSuccess) ?></aside>
            <?php endif; ?>
        </article>

        <?php if ($plugins === []): ?>
            <section class="admin-card" role="status">
                <p>No plugins found in <code>plugins/</code>.</p>
            </section>
        <?php else: ?>
            <div class="admin-grid">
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
                            <h3><?= View::e((string) ($plugin['name'] ?? $slug)) ?></h3>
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
            </div>
        <?php endif; ?>
    </section>
</div>
