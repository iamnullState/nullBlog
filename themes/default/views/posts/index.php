<?php

declare(strict_types=1);

use App\Core\Hooks;
use App\Core\View;

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$showSearch = str_starts_with($currentPath, '/posts');
$hasActiveFilter = (($search ?? '') !== '' || !empty($categorySlug) || !empty($tagSlug));
?>
<h1>Posts</h1>

<?php if ($showSearch): ?>
    <?php View::partial('partials/ui/search-form', [
        'action' => '/posts',
        'query'  => (string) ($search ?? $_GET['q'] ?? ''),
    ]); ?>
<?php endif; ?>

<?php if ($hasActiveFilter): ?>
    <div class="cluster active-filters" role="region" aria-label="Active filters" style="margin-bottom: 1.25rem;">
        <?php if (($search ?? '') !== ''): ?>
            <span class="badge badge-muted">Search: <?= View::e((string) $search) ?></span>
        <?php endif; ?>
        <?php if (!empty($categorySlug)): ?>
            <span class="badge badge-accent">Category: <?= View::e((string) $categorySlug) ?></span>
        <?php endif; ?>
        <?php if (!empty($tagSlug)): ?>
            <span class="badge">Tag: <?= View::e((string) $tagSlug) ?></span>
        <?php endif; ?>
        <a class="btn btn-sm" href="/posts">Clear</a>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <?php View::partial('partials/ui/alert', [
        'type'    => 'warning',
        'title'   => 'Notice',
        'message' => $error,
    ]); ?>
<?php elseif (empty($posts)): ?>
    <?php View::partial('partials/ui/empty-state', [
        'title'       => $hasActiveFilter ? 'No matching posts' : 'No posts yet',
        'message'     => $hasActiveFilter
            ? 'No published posts matched your current search or filter.'
            : 'Published posts will appear here once added.',
        'actionHref'  => $hasActiveFilter ? '/posts' : '/',
        'actionLabel' => $hasActiveFilter ? 'View All Posts' : 'Back to Home',
    ]); ?>
<?php else: ?>
    <?php Hooks::doAction('posts.index.before', $posts); ?>

    <section class="stack" aria-label="Blog posts">
        <?php foreach ($posts as $post): ?>
            <?php View::partial('partials/ui/post-card', ['post' => $post]); ?>
        <?php endforeach; ?>
    </section>

    <?php Hooks::doAction('posts.index.after', $posts); ?>

    <?php View::partial('partials/ui/pagination', [
        'currentPage' => $currentPage ?? 1,
        'totalPages'  => $totalPages ?? 1,
        'baseUrl'     => $paginationBaseUrl ?? '/posts',
    ]); ?>
<?php endif; ?>
