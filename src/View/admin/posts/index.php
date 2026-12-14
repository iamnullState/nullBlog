<?php

declare(strict_types=1);

use App\Core\Security;
use App\Core\View;

$posts = $posts ?? [];
$search = (string) ($search ?? '');
$statusFilter = (string) ($statusFilter ?? '');
$hasFilter = ($search !== '' || $statusFilter !== '');
$paginationBaseUrl = (string) ($paginationBaseUrl ?? '/admin/posts');
$paginationSep = str_contains($paginationBaseUrl, '?') ? '&' : '?';
?>
<header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; gap: 1rem; flex-wrap: wrap;">
    <p style="margin: 0; color: var(--admin-muted);">Create, edit, and publish blog posts.</p>
    <a class="admin-btn admin-btn-primary" href="/admin/posts/create" title="Create new post">
        <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        <span>New Post</span>
    </a>
</header>

<form class="admin-filter-bar" method="get" action="/admin/posts" role="search" aria-label="Filter posts">
    <input
        class="admin-input"
        type="search"
        name="q"
        value="<?= View::e($search) ?>"
        placeholder="Search title, subject, or slug..."
        aria-label="Search posts"
    >
    <select class="admin-select" name="status" aria-label="Filter by status">
        <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>All statuses</option>
        <option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>>Published</option>
        <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>Draft</option>
    </select>
    <button type="submit" class="admin-btn admin-btn-icon" title="Filter posts" aria-label="Filter posts">
        <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
    </button>
    <?php if ($hasFilter): ?>
        <a class="admin-btn admin-btn-icon" href="/admin/posts" title="Clear filters" aria-label="Clear filters">
            <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </a>
    <?php endif; ?>
</form>

<?php if (!empty($error)): ?>
    <aside class="admin-alert admin-alert-error" role="alert" style="margin-bottom: 1rem;"><?= View::e($error) ?></aside>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <aside class="admin-alert admin-alert-success" role="status" style="margin-bottom: 1rem;"><?= View::e($success) ?></aside>
<?php endif; ?>

<?php if ($posts === []): ?>
    <section class="admin-card" role="status">
        <?php if ($hasFilter): ?>
            <p>No posts matched your current search or status filter.</p>
        <?php else: ?>
            <p>No posts yet. Click <strong>New Post</strong> to write your first entry.</p>
        <?php endif; ?>
    </section>
<?php else: ?>
    <section class="admin-table-wrap" aria-label="Blog posts">
        <table class="admin-table">
            <caption class="sr-only">List of blog posts</caption>
            <thead>
                <tr>
                    <th scope="col">Title</th>
                    <th scope="col">Category</th>
                    <th scope="col">Status</th>
                    <th scope="col">Format</th>
                    <th scope="col">Timestamp (24h)</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($posts as $post): ?>
                    <?php $ts = (string) ($post['timestamp_24h'] ?? ''); $isPinned = !empty($post['is_pinned']); ?>
                    <tr>
                        <td>
                            <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                                <strong><?= View::e((string) ($post['title'] ?? '')) ?></strong>
                                <?php if ($isPinned): ?>
                                    <span class="admin-badge">Pinned</span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($post['subject'])): ?>
                                <p style="margin: 0.15rem 0 0; font-size: 0.8rem; color: var(--admin-muted);"><?= View::e((string) $post['subject']) ?></p>
                            <?php endif; ?>
                        </td>
                        <td><?= View::e((string) ($post['category']['name'] ?? '—')) ?></td>
                        <td><span class="admin-badge"><?= View::e((string) ($post['status'] ?? 'draft')) ?></span></td>
                        <td><code><?= View::e((string) ($post['content_format'] ?? 'markdown')) ?></code></td>
                        <td style="font-size: 0.85rem; white-space: nowrap;">
                            <time datetime="<?= View::e($ts) ?>"><?= View::e($ts) ?></time>
                        </td>
                        <td style="white-space: nowrap;">
                            <div class="admin-btn-group">
                                <?php if (!empty($post['slug'])): ?>
                                    <?php $isDraft = (($post['status'] ?? 'draft') !== 'published'); ?>
                                    <a class="admin-btn admin-btn-icon" href="/posts/<?= View::e((string) $post['slug']) ?>" target="_blank" rel="noopener noreferrer" title="<?= $isDraft ? 'Preview draft' : 'View post' ?>" aria-label="<?= $isDraft ? 'Preview draft' : 'View' ?> <?= View::e((string) ($post['title'] ?? 'post')) ?>">
                                        <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </a>
                                <?php endif; ?>
                                <form method="post" action="/admin/posts/<?= View::e((string) $post['id']) ?>/pin" style="display: inline; margin: 0;">
                                    <?= Security::csrfField() ?>
                                    <button type="submit" class="admin-btn<?= $isPinned ? ' admin-btn-primary' : '' ?> admin-btn-icon" title="<?= $isPinned ? 'Unpin post' : 'Pin post to top' ?>" aria-label="<?= $isPinned ? 'Unpin' : 'Pin' ?> <?= View::e((string) ($post['title'] ?? 'post')) ?>">
                                        <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><line x1="12" y1="17" x2="12" y2="22"/><path d="M5 17h14v-2l-2-2V7l2-2V4H5v1l2 2v6l-2 2v2z"/></svg>
                                    </button>
                                </form>
                                <a class="admin-btn admin-btn-icon" href="/admin/posts/<?= View::e((string) $post['id']) ?>/edit" title="Edit post" aria-label="Edit <?= View::e((string) ($post['title'] ?? 'post')) ?>">
                                    <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                </a>
                                <form method="post" action="/admin/posts/<?= View::e((string) $post['id']) ?>/delete" style="display: inline; margin: 0;">
                                    <?= Security::csrfField() ?>
                                    <button type="submit" class="admin-btn admin-btn-danger admin-btn-icon" data-confirm="Delete this post permanently?" title="Delete post" aria-label="Delete <?= View::e((string) ($post['title'] ?? 'post')) ?>">
                                        <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <?php if (($totalPages ?? 1) > 1): ?>
        <?php $cp = max(1, (int) ($currentPage ?? 1)); $tp = max(1, (int) ($totalPages ?? 1)); ?>
        <nav class="admin-pagination" aria-label="Posts pagination">
            <?php if ($cp > 1): ?>
                <a class="admin-btn admin-btn-sm" href="<?= View::e($paginationBaseUrl . $paginationSep . 'page=' . ($cp - 1)) ?>">&larr; Prev</a>
            <?php else: ?>
                <span class="admin-btn admin-btn-sm is-disabled" aria-disabled="true">&larr; Prev</span>
            <?php endif; ?>
            <span class="admin-pagination-info">Page <?= View::e((string) $cp) ?> of <?= View::e((string) $tp) ?> (<?= View::e((string) ($totalPosts ?? count($posts))) ?> total)</span>
            <?php if ($cp < $tp): ?>
                <a class="admin-btn admin-btn-sm" href="<?= View::e($paginationBaseUrl . $paginationSep . 'page=' . ($cp + 1)) ?>">Next &rarr;</a>
            <?php else: ?>
                <span class="admin-btn admin-btn-sm is-disabled" aria-disabled="true">Next &rarr;</span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
