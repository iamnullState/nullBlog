<?php

declare(strict_types=1);

use App\Core\View;
?>
<section class="hero">
    <h1>Welcome to <?= View::e($siteName ?? (string) env('APP_NAME', 'nullBlog')) ?></h1>
    <p class="hero-lead"><?= View::e($tagline ?? '') ?></p>
    <div class="cluster">
        <a class="btn btn-primary" href="/posts">Browse Posts</a>
        <a class="btn" href="/about">About</a>
    </div>
</section>

<?php View::partial('partials/ui/author-card', [
    'site'          => $site ?? [],
    'adminUsername' => $adminUsername ?? '',
]); ?>
