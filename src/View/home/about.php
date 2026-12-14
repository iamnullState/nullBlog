<?php

declare(strict_types=1);

use App\Core\View;
?>
<?php View::partial('partials/ui/breadcrumbs', [
    'items' => [
        ['label' => 'Home', 'href' => '/'],
        ['label' => 'About'],
    ],
]); ?>

<h1>About <?= View::e($siteName ?? 'nullBlog') ?></h1>
<?php if (!empty($tagline)): ?>
    <p class="hero-lead"><?= View::e($tagline) ?></p>
<?php endif; ?>

<?php View::partial('partials/ui/author-card', [
    'site'          => $site ?? [],
    'adminUsername' => $adminUsername ?? '',
]); ?>
