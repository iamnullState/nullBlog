<?php

declare(strict_types=1);

use App\Core\View;

/** @var array<int, string> $tags */
$tags = $tags ?? [];
/** @var array<int, array<string, mixed>> $recentPosts */
$recentPosts = $recentPosts ?? [];
?>
<aside class="sidebar">
    <section class="card sidebar-widget">
        <h3>Search</h3>
        <?php View::partial('partials/ui/search-form', ['query' => $query ?? '']); ?>
    </section>

    <?php if ($tags !== []): ?>
        <section class="card sidebar-widget">
            <h3>Tags</h3>
            <div class="cluster">
                <?php foreach ($tags as $tag): ?>
                    <?php View::partial('partials/ui/badge', [
                        'label' => $tag,
                        'href'  => '/posts?tag=' . rawurlencode($tag),
                    ]); ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($recentPosts !== []): ?>
        <section class="card sidebar-widget">
            <h3>Recent Posts</h3>
            <ul class="sidebar-list">
                <?php foreach ($recentPosts as $item): ?>
                    <li>
                        <a href="/posts/<?= View::e($item['slug'] ?? '') ?>">
                            <?= View::e($item['title'] ?? 'Untitled') ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
</aside>
