<?php

declare(strict_types=1);

use App\Core\Hooks;
use App\Core\View;

/** @var array<string, mixed> $post */
$post = $post ?? [];
$slug = (string) ($post['slug'] ?? '');
$title = (string) ($post['title'] ?? 'Untitled');
$subject = (string) ($post['subject'] ?? '');
$rawSub = trim(strip_tags((string) ($post['sub_content'] ?? $post['excerpt'] ?? '')));
$subContent = $rawSub;
if ($subContent === '' && !empty($post['content'] ?? $post['body'] ?? '')) {
    $plain = trim(strip_tags((string) ($post['content'] ?? $post['body'])));
    $subContent = mb_strlen($plain) > 180 ? mb_substr($plain, 0, 177) . '...' : $plain;
}
$timestamp = (string) ($post['timestamp_24h'] ?? $post['published_at'] ?? $post['created_at'] ?? '');
$category = is_array($post['category'] ?? null) ? $post['category'] : null;
$featuredMedia = is_array($post['featured_media'] ?? null) ? $post['featured_media'] : null;
$tags = is_array($post['tags'] ?? null) ? $post['tags'] : [];
$isPinned = !empty($post['is_pinned']);
?>
<article class="card post-card<?= $isPinned ? ' is-pinned' : '' ?>">
    <?php if ($featuredMedia !== null && !empty($featuredMedia['relative_path'])): ?>
        <?php $mediaAlt = (string) ($featuredMedia['alt_text'] ?? $title); ?>
        <figure class="post-thumb-btn">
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

    <header>
        <?php if ($isPinned): ?>
            <p class="post-pin-label">
                <svg class="post-pin-icon" viewBox="0 0 24 24" aria-hidden="true"><line x1="12" y1="17" x2="12" y2="22"/><path d="M5 17h14v-2l-2-2V7l2-2V4H5v1l2 2v6l-2 2v2z"/></svg>
                <span>Pinned</span>
            </p>
        <?php endif; ?>
        <h2 class="post-card-title">
            <a href="/posts/<?= View::e($slug) ?>"><?= View::e($title) ?></a>
        </h2>

        <?php if ($subject !== ''): ?>
            <p class="post-meta" style="margin-bottom: 0.35rem;"><strong><?= View::e($subject) ?></strong></p>
        <?php endif; ?>

        <?php if ($timestamp !== '' || !empty($post['author']) || $category !== null): ?>
            <p class="post-meta">
                <?php if ($timestamp !== ''): ?>
                    <time datetime="<?= View::e($timestamp) ?>"><?= View::e($timestamp) ?></time>
                <?php endif; ?>
                <?php if (!empty($post['author'])): ?>
                    <span>by <?= View::e($post['author']) ?></span>
                <?php endif; ?>
                <?php if ($category !== null): ?>
                    <?php View::partial('partials/ui/badge', [
                        'label'   => (string) ($category['name'] ?? ''),
                        'href'    => '/posts?category=' . rawurlencode((string) ($category['slug'] ?? '')),
                        'variant' => 'accent',
                    ]); ?>
                <?php endif; ?>
                <?php Hooks::doAction('post.card.meta', $post); ?>
            </p>
        <?php endif; ?>
    </header>

    <?php if ($subContent !== ''): ?>
        <p class="post-excerpt"><?= View::e($subContent) ?></p>
    <?php endif; ?>

    <footer class="post-card-footer">
        <a class="read-more" href="/posts/<?= View::e($slug) ?>">Read more <span class="sr-only">about <?= View::e($title) ?></span>&rarr;</a>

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
                    <a class="badge badge-muted post-tags-more" href="/posts/<?= View::e($slug) ?>" aria-label="<?= View::e((string) $overflowCount) ?> more tags">+<?= View::e((string) $overflowCount) ?></a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
        <?php Hooks::doAction('post.card.footer', $post); ?>
    </footer>
</article>
