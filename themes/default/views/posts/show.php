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
use App\Core\Security;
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
$readingMinutes = max(1, (int) ($post['reading_time_minutes'] ?? 1));
$hasCover = ($featuredMedia !== null && !empty($featuredMedia['relative_path']));
$scheme = Security::isHttps() ? 'https' : 'http';
$rawHost = trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
$safeHost = preg_replace('/[^a-zA-Z0-9.\-:]/', '', $rawHost) ?: 'localhost';
$shareUrl = $scheme . '://' . $safeHost . '/posts/' . rawurlencode((string) ($post['slug'] ?? ''));
$bskyShare = 'https://bsky.app/intent/compose?text=' . rawurlencode($postTitle . ' ' . $shareUrl);
$xShare = 'https://x.com/intent/tweet?text=' . rawurlencode($postTitle) . '&url=' . rawurlencode($shareUrl);
$emailShare = 'mailto:?subject=' . rawurlencode($postTitle) . '&body=' . rawurlencode($postTitle . "\n\n" . $shareUrl);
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

            <p class="post-meta">
                <?php if (!empty($post['author'])): ?>
                    <span>by <?= View::e($post['author']) ?></span>
                <?php endif; ?>
                <span><?= View::e((string) $readingMinutes) ?> min read</span>
                <?php Hooks::doAction('post.show.meta', $post); ?>
            </p>

            <?php if ($category !== null || $tags !== []): ?>
                <?php
                $mobileMaxTags = $category !== null ? 2 : 3;
                $overflowCount = max(0, count($tags) - $mobileMaxTags);
                ?>
                <nav class="post-tags" aria-label="Category and tags">
                    <?php if ($category !== null): ?>
                        <?php View::partial('partials/ui/badge', [
                            'label'   => (string) ($category['name'] ?? ''),
                            'href'    => '/posts?category=' . rawurlencode((string) ($category['slug'] ?? '')),
                            'variant' => 'accent',
                        ]); ?>
                    <?php endif; ?>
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

            <?php if ($subContent !== ''): ?>
                <blockquote class="post-feature-quote">
                    <?= ContentRenderer::render($subContent, $contentFormat, ['post' => $post, 'field' => 'sub_content']) ?>
                </blockquote>
            <?php endif; ?>

            <div class="post-feature-footer">
                <div class="post-share-actions" role="group" aria-label="Share post">
                    <button
                        type="button"
                        class="post-share-btn"
                        data-copy-link
                        data-copy-url="<?= View::e($shareUrl) ?>"
                        aria-label="Copy link to post"
                        title="Copy link"
                    >
                        <svg class="post-share-icon icon-link" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                        <svg class="post-share-icon icon-check" viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                    </button>

                    <a
                        class="post-share-btn"
                        href="<?= View::e($bskyShare) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="Share on Bluesky"
                        title="Share on Bluesky"
                    >
                        <svg class="post-share-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 10.8C10.4 7.7 6.8 3.5 4.2 3.5 2.4 3.5 2 5.4 2 7.1c0 3.6 1.9 5.5 4.5 6.1-2 .4-3.2 1.5-2.3 3.4 1.2 2.4 4.1 3 6.2 1.1.7-.7 1.2-1.6 1.6-2.5.4.9.9 1.8 1.6 2.5 2.1 1.9 5 1.3 6.2-1.1.9-1.9-.3-3-2.3-3.4 2.6-.6 4.5-2.5 4.5-6.1 0-1.7-.4-3.6-2.2-3.6-2.6 0-6.2 4.2-7.8 7.3Z"/></svg>
                    </a>

                    <a
                        class="post-share-btn"
                        href="<?= View::e($xShare) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="Share on X"
                        title="Share on X"
                    >
                        <svg class="post-share-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4l16 16M20 4L4 20"/></svg>
                    </a>

                    <a
                        class="post-share-btn"
                        href="<?= View::e($emailShare) ?>"
                        aria-label="Share via Email"
                        title="Share via Email"
                    >
                        <svg class="post-share-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14"/><polyline points="3 7 12 13 21 7"/></svg>
                    </a>
                </div>

                <?php if ($timestamp !== ''): ?>
                    <time class="post-feature-time" datetime="<?= View::e($timestamp) ?>">Published <?= View::e($timestamp) ?></time>
                <?php endif; ?>
            </div>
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
