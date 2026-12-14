<?php

declare(strict_types=1);

use App\Core\ContentRenderer;
use App\Core\View;
use App\Model\Post;

$page = $page ?? [];
$pluginCfg = $pluginCfg ?? [];
$isPreview = !empty($isPreview);

$pageTitle = (string) ($page['title'] ?? 'Page');
$subtitle = trim((string) ($page['subtitle'] ?? ''));
$content = (string) ($page['content'] ?? '');
$contentFormat = ($page['content_format'] ?? 'markdown') === 'richtext' ? 'richtext' : 'markdown';
$featuredMedia = is_array($page['featured_media'] ?? null) ? $page['featured_media'] : null;
$hasCover = ($featuredMedia !== null && !empty($featuredMedia['relative_path']));
$tags = is_array($page['tags_list'] ?? null) ? $page['tags_list'] : [];
$updatedAt = Post::formatTimestamp((string) ($page['updated_at'] ?? $page['published_at'] ?? ''));
$ancestors = is_array($ancestors ?? null) ? $ancestors : [];
$breadcrumbItems = [
    ['label' => 'Home', 'href' => '/'],
];
foreach ($ancestors as $anc) {
    if (($anc['status'] ?? 'draft') === 'published' && !empty($anc['slug'])) {
        $breadcrumbItems[] = [
            'label' => (string) ($anc['title'] ?? 'Page'),
            'href'  => '/p/' . rawurlencode((string) $anc['slug']),
        ];
    } else {
        $breadcrumbItems[] = [
            'label' => (string) ($anc['title'] ?? 'Page'),
        ];
    }
}
$breadcrumbItems[] = ['label' => $pageTitle];
?>
<?php View::partial('partials/ui/breadcrumbs', [
    'items' => $breadcrumbItems,
]); ?>

<article class="post-article">
    <?php if ($isPreview): ?>
        <aside class="alert alert-warning" role="status" style="margin-bottom: 1rem;">
            <strong>Draft Preview:</strong> This page is not published yet and is only visible because you are signed in as admin.
            <a href="/admin/pages/<?= View::e((string) ($page['id'] ?? '')) ?>/edit">Edit page</a>
        </aside>
    <?php endif; ?>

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
            <h1 class="post-title"><?= View::e($pageTitle) ?></h1>

            <?php if ($subtitle !== ''): ?>
                <p class="hero-lead" style="margin: 0.5rem 0 0;"><?= View::e($subtitle) ?></p>
            <?php endif; ?>

            <?php if ($tags !== []): ?>
                <?php
                $mobileMaxTags = 3;
                $overflowCount = max(0, count($tags) - $mobileMaxTags);
                ?>
                <nav class="post-tags" aria-label="Page tags" style="margin-top: 0.75rem;">
                    <?php foreach (array_values($tags) as $idx => $tag): ?>
                        <?php View::partial('partials/ui/badge', [
                            'label'      => (string) ($tag['name'] ?? ''),
                            'href'       => '/posts?tag=' . rawurlencode((string) ($tag['slug'] ?? '')),
                            'extraClass' => $idx >= $mobileMaxTags ? 'post-tag-overflow' : '',
                        ]); ?>
                    <?php endforeach; ?>
                    <?php if ($overflowCount > 0): ?>
                        <button type="button" class="badge badge-muted post-tags-more" data-expand-tags aria-label="Show <?= View::e((string) $overflowCount) ?> more tags">+<?= View::e((string) $overflowCount) ?></button>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>

            <?php if (!empty($pluginCfg['show_updated_at']) && $updatedAt !== ''): ?>
                <div class="post-feature-footer">
                    <time class="post-feature-time" datetime="<?= View::e($updatedAt) ?>">Updated <?= View::e($updatedAt) ?></time>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <section class="post-body" aria-label="Page content">
        <?= ContentRenderer::render($content, $contentFormat, ['page' => $page, 'field' => 'content']) ?>
    </section>
</article>
