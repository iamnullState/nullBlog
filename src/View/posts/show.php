<?php

declare(strict_types=1);

/**
 * Single Post View (src/View/posts/show.php)
 *
 * Rendered by: App\Controller\PostController::show(string $slug)
 *
 * Variables passed from controller:
 * - @var string $title Page title (post title)
 * - @var array{
 *     id: int,
 *     user_id: int|null,
 *     category_id: int|null,
 *     featured_media_id: int|null,
 *     title: string,
 *     subject: string|null,
 *     slug: string,
 *     sub_content: string|null,
 *     content: string,
 *     content_format: 'markdown'|'richtext',
 *     status: 'draft'|'published',
 *     published_at: string|null,
 *     created_at: string,
 *     updated_at: string,
 *     timestamp_24h: string,
 *     author: string|null,
 *     category: array{id: int, name: string, slug: string, description: string|null}|null,
 *     featured_media: array{id: int, filename: string, relative_path: string, mime_type: string, file_size: int, width: int, height: int, alt_text: string|null}|null,
 *     tags: array<int, array{id: int, name: string, slug: string}>
 *   } $post Post row hydrated by App\Model\Post::findBySlug() / Post::attachRelations()
 *
 * Plugin hooks fired in this view:
 * - Action: post.show.meta ($post)
 * - Action: post.show.before_content ($post)
 * - Filter: post.content.raw ($text, $format, ['post' => $post, 'field' => 'sub_content'|'content'])
 * - Filter: post.content.render ($html, $format, ['post' => $post, 'field' => 'sub_content'|'content'])
 * - Action: post.show.after_content ($post)
 */

use App\Core\ContentRenderer;
use App\Core\Hooks;
use App\Core\View;

$postTitle = (string) ($post['title'] ?? 'Post');
$subject = (string) ($post['subject'] ?? '');
$subContent = (string) ($post['sub_content'] ?? $post['excerpt'] ?? '');
$content = (string) ($post['content'] ?? $post['body'] ?? '');
$contentFormat = (string) ($post['content_format'] ?? 'markdown');
$timestamp = (string) ($post['timestamp_24h'] ?? $post['published_at'] ?? $post['created_at'] ?? '');
$category = is_array($post['category'] ?? null) ? $post['category'] : null;
$featuredMedia = is_array($post['featured_media'] ?? null) ? $post['featured_media'] : null;
$tags = is_array($post['tags'] ?? null) ? $post['tags'] : [];
$readingMinutes = max(1, (int) ($post['reading_time_minutes'] ?? 1));
?>
<?php View::partial('partials/ui/breadcrumbs', [
    'items' => [
        ['label' => 'Home', 'href' => '/'],
        ['label' => 'Posts', 'href' => '/posts'],
        ['label' => $postTitle],
    ],
]); ?>

<?php if (!empty($isDraftPreview)): ?>
    <?php View::partial('partials/ui/alert', [
        'type'    => 'warning',
        'title'   => 'Draft Preview',
        'message' => 'This post is not published yet and is only visible because you are signed in as admin.',
    ]); ?>
<?php endif; ?>

<article class="post-article">
    <header>
        <h1><?= View::e($postTitle) ?></h1>

        <?php if ($subject !== ''): ?>
            <p class="hero-lead" style="margin-bottom: 0.5rem;"><?= View::e($subject) ?></p>
        <?php endif; ?>

        <?php if ($timestamp !== '' || !empty($post['author']) || $category !== null): ?>
            <p class="post-meta">
                <?php if ($timestamp !== ''): ?>
                    <time datetime="<?= View::e($timestamp) ?>">Published <?= View::e($timestamp) ?></time>
                <?php endif; ?>
                <?php if (!empty($post['author'])): ?>
                    <span>by <?= View::e($post['author']) ?></span>
                <?php endif; ?>
                <span><?= View::e((string) $readingMinutes) ?> min read</span>
                <?php if ($category !== null): ?>
                    <?php View::partial('partials/ui/badge', [
                        'label'   => (string) ($category['name'] ?? ''),
                        'href'    => '/posts?category=' . rawurlencode((string) ($category['slug'] ?? '')),
                        'variant' => 'accent',
                    ]); ?>
                <?php endif; ?>
                <?php Hooks::doAction('post.show.meta', $post); ?>
            </p>
        <?php endif; ?>

        <?php if ($tags !== []): ?>
            <?php
            $mobileMaxTags = 3;
            $overflowCount = max(0, count($tags) - $mobileMaxTags);
            ?>
            <nav class="post-tags" aria-label="Post tags">
                <?php foreach (array_values($tags) as $idx => $tag): ?>
                    <?php
                    $tagLabel = is_array($tag) ? (string) ($tag['name'] ?? '') : (string) $tag;
                    $tagSlug = is_array($tag) ? (string) ($tag['slug'] ?? '') : $tagLabel;
                    ?>
                    <?php View::partial('partials/ui/badge', [
                        'label'      => $tagLabel,
                        'href'       => '/posts?tag=' . rawurlencode($tagSlug),
                        'extraClass' => $idx >= $mobileMaxTags ? 'post-tag-overflow' : '',
                    ]); ?>
                <?php endforeach; ?>
                <?php if ($overflowCount > 0): ?>
                    <button type="button" class="badge badge-muted post-tags-more" data-expand-tags aria-label="Show <?= View::e((string) $overflowCount) ?> more tags">+<?= View::e((string) $overflowCount) ?></button>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </header>

    <?php if ($featuredMedia !== null && !empty($featuredMedia['relative_path'])): ?>
        <?php $mediaAlt = (string) ($featuredMedia['alt_text'] ?? $postTitle); ?>
        <figure class="post-thumb-btn post-thumb-btn-article">
            <button
                type="button"
                class="post-thumb-trigger"
                data-lightbox-src="<?= View::e((string) $featuredMedia['relative_path']) ?>"
                data-lightbox-alt="<?= View::e($mediaAlt) ?>"
                aria-label="Expand image: <?= View::e($mediaAlt) ?>"
            >
                <img
                    class="post-thumb"
                    src="<?= View::e((string) $featuredMedia['relative_path']) ?>"
                    alt="<?= View::e($mediaAlt) ?>"
                    loading="lazy"
                >
            </button>
        </figure>
    <?php endif; ?>

    <?php Hooks::doAction('post.show.before_content', $post); ?>

    <?php if ($subContent !== ''): ?>
        <blockquote><?= ContentRenderer::render($subContent, $contentFormat, ['post' => $post, 'field' => 'sub_content']) ?></blockquote>
    <?php endif; ?>

    <section class="post-body" aria-label="Post content">
        <?= ContentRenderer::render($content, $contentFormat, ['post' => $post, 'field' => 'content']) ?>
    </section>

    <?php Hooks::doAction('post.show.after_content', $post); ?>

    <?php
    $prevPost = is_array($adjacent['prev'] ?? null) ? $adjacent['prev'] : null;
    $nextPost = is_array($adjacent['next'] ?? null) ? $adjacent['next'] : null;
    ?>
    <?php if ($prevPost !== null || $nextPost !== null): ?>
        <nav class="post-adjacent-nav" aria-label="Adjacent posts">
            <div>
                <?php if ($prevPost !== null): ?>
                    <a class="post-adjacent-link" href="/posts/<?= View::e((string) $prevPost['slug']) ?>">
                        <small>&larr; Previous</small>
                        <strong><?= View::e((string) $prevPost['title']) ?></strong>
                    </a>
                <?php endif; ?>
            </div>
            <div style="text-align: right;">
                <?php if ($nextPost !== null): ?>
                    <a class="post-adjacent-link" href="/posts/<?= View::e((string) $nextPost['slug']) ?>">
                        <small>Next &rarr;</small>
                        <strong><?= View::e((string) $nextPost['title']) ?></strong>
                    </a>
                <?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>
</article>
