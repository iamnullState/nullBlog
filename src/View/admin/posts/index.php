<?php

declare(strict_types=1);

use App\Core\Security;
use App\Core\View;

$posts = $posts ?? [];
?>
<header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; gap: 1rem; flex-wrap: wrap;">
    <p style="margin: 0; color: var(--admin-muted);">Create, edit, and publish blog posts.</p>
    <a class="admin-btn admin-btn-primary" href="/admin/posts/create">New Post</a>
</header>

<?php if (!empty($error)): ?>
    <aside class="admin-alert admin-alert-error" role="alert" style="margin-bottom: 1rem;"><?= View::e($error) ?></aside>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <aside class="admin-alert admin-alert-success" role="status" style="margin-bottom: 1rem;"><?= View::e($success) ?></aside>
<?php endif; ?>

<?php if ($posts === []): ?>
    <section class="admin-card" role="status">
        <p>No posts yet. Click <strong>New Post</strong> to write your first entry.</p>
    </section>
<?php else: ?>
    <section aria-label="Blog posts">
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
                    <?php $ts = (string) ($post['timestamp_24h'] ?? ''); ?>
                    <tr>
                        <td>
                            <strong><?= View::e((string) ($post['title'] ?? '')) ?></strong>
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
                            <a class="admin-btn admin-btn-sm" href="/admin/posts/<?= View::e((string) $post['id']) ?>/edit">Edit</a>
                            <form method="post" action="/admin/posts/<?= View::e((string) $post['id']) ?>/delete" style="display: inline;">
                                <?= Security::csrfField() ?>
                                <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
<?php endif; ?>
