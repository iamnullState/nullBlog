<?php

declare(strict_types=1);

/**
 * Default Theme Single Post View (themes/default/views/posts/show.php)
 *
 * Renders the post header, sub-content quote, and cover photo background inside
 * a featured card matching the default theme's accent-bordered style.
 */

use App\Core\ContentRenderer;
use App\Core\Hooks;
use App\Core\View;
use App\Model\Setting;

$postTitle = (string) ($post['title'] ?? 'Post');
$subject = (string) ($post['subject'] ?? '');
$subContent = (string) ($post['sub_content'] ?? $post['excerpt'] ?? '');
$content = (string) ($post['content'] ?? $post['body'] ?? '');
$contentFormat = (string) ($post['content_format'] ?? 'markdown');
$timestamp = (string) ($post['timestamp_24h'] ?? $post['published_at'] ?? $post['created_at'] ?? '');
$category = is_array($post['category'] ?? null) ? $post['category'] : null;
$featuredMedia = is_array($post['featured_media'] ?? null) ? $post['featured_media'] : null;
$tags = is_array($post['tags'] ?? null) ? $post['tags'] : [];
$hasCover = ($featuredMedia !== null && !empty($featuredMedia['relative_path']));
?>
<?php View::partial('partials/ui/breadcrumbs', [
    'items' => [
        ['label' => 'Home', 'href' => '/'],
        ['label' => 'Posts', 'href' => '/posts'],
        ['label' => $postTitle],
    ],
]); ?>

<article class="post-article">
    <header class="post-feature-card<?= $hasCover ? ' has-cover' : '' ?>">
        <?php if ($hasCover): ?>
            <figure class="post-feature-bg" aria-hidden="true">
                <img
                    class="post-feature-bg-img"
                    src="<?= View::e((string) $featuredMedia['relative_path']) ?>"
                    alt=""
                >
            </figure>
        <?php endif; ?>

        <div class="post-feature-body">
            <h1 class="post-title"><?= View::e($postTitle) ?></h1>

            <?php if ($subject !== ''): ?>
                <p class="hero-lead" style="margin-bottom: 0.65rem;"><?= View::e($subject) ?></p>
            <?php endif; ?>

            <?php if ($timestamp !== '' || !empty($post['author'])): ?>
                <p class="post-meta">
                    <?php if ($timestamp !== ''): ?>
                        <time datetime="<?= View::e($timestamp) ?>">Published <?= View::e($timestamp) ?></time>
                    <?php endif; ?>
                    <?php if (!empty($post['author'])): ?>
                        <span>by <?= View::e($post['author']) ?></span>
                    <?php endif; ?>
                    <?php Hooks::doAction('post.show.meta', $post); ?>
                </p>
            <?php endif; ?>

            <?php if ($category !== null || $tags !== []): ?>
                <nav class="post-tags" aria-label="Category and tags">
                    <?php if ($category !== null): ?>
                        <?php View::partial('partials/ui/badge', [
                            'label'   => (string) ($category['name'] ?? ''),
                            'href'    => '/posts?category=' . rawurlencode((string) ($category['slug'] ?? '')),
                            'variant' => 'accent',
                        ]); ?>
                    <?php endif; ?>
                    <?php foreach ($tags as $tag): ?>
                        <?php
                        $tagLabel = is_array($tag) ? (string) ($tag['name'] ?? '') : (string) $tag;
                        $tagSlug = is_array($tag) ? (string) ($tag['slug'] ?? '') : $tagLabel;
                        ?>
                        <?php View::partial('partials/ui/badge', [
                            'label' => $tagLabel,
                            'href'  => '/posts?tag=' . rawurlencode($tagSlug),
                        ]); ?>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <?php if ($subContent !== ''): ?>
                <blockquote class="post-feature-quote">
                    <?= ContentRenderer::render($subContent, $contentFormat, ['post' => $post, 'field' => 'sub_content']) ?>
                </blockquote>
            <?php endif; ?>
        </div>
    </header>

    <?php Hooks::doAction('post.show.before_content', $post); ?>

    <section class="post-body" aria-label="Post content">
        <?= ContentRenderer::render($content, $contentFormat, ['post' => $post, 'field' => 'content']) ?>
    </section>

    <?php Hooks::doAction('post.show.after_content', $post); ?>

    <?php View::partial('partials/ui/author-card', [
        'site'          => Setting::site(),
        'adminUsername' => (string) ($post['author'] ?? env('ADMIN_USER', '')),
    ]); ?>

    <footer class="cluster" style="margin-top: 1.5rem;">
        <a class="btn btn-sm" href="/posts">&larr; Back to posts</a>
    </footer>
</article>
