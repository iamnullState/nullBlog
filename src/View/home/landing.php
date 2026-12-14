<?php

declare(strict_types=1);

/**
 * Static Landing Page Template (src/View/home/landing.php)
 *
 * Edit this file directly to customize your static homepage, or override it
 * per theme at themes/<theme-slug>/views/home/landing.php.
 *
 * Toggle between this static landing page and the blog post listing at:
 * /admin/settings?tab=blog
 */

use App\Core\View;
?>
<section class="hero" aria-labelledby="landing-heading">
    <h1 id="landing-heading">Welcome to <?= View::e($siteName ?? (string) env('APP_NAME', 'nullBlog')) ?></h1>
    <?php if (!empty($tagline)): ?>
        <p class="hero-lead"><?= View::e($tagline) ?></p>
    <?php endif; ?>
    <nav class="cluster" aria-label="Landing actions">
        <a class="btn btn-primary" href="/posts">Read the Blog</a>
        <a class="btn" href="/about">About</a>
    </nav>
</section>

<?php View::partial('partials/ui/author-card', [
    'site'          => $site ?? [],
    'adminUsername' => $adminUsername ?? '',
]); ?>
