<?php

declare(strict_types=1);

use App\Core\Hooks;
use App\Core\View;

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$showSearch = str_starts_with($currentPath, '/posts');
?>
<h1>Posts</h1>

<?php if ($showSearch): ?>
    <?php View::partial('partials/ui/search-form', [
        'action' => '/posts',
        'query'  => (string) ($_GET['q'] ?? ''),
    ]); ?>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <?php View::partial('partials/ui/alert', [
        'type'    => 'warning',
        'title'   => 'Notice',
        'message' => $error,
    ]); ?>
<?php elseif (empty($posts)): ?>
    <?php View::partial('partials/ui/empty-state', [
        'title'       => 'No posts yet',
        'message'     => 'Published posts will appear here once added.',
        'actionHref'  => '/',
        'actionLabel' => 'Back to Home',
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
        'baseUrl'     => '/posts',
    ]); ?>
<?php endif; ?>
