<?php

declare(strict_types=1);

use App\Core\Hooks;
use App\Core\View;

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$pluginNav = Hooks::applyFilter('frontend.nav', []);
?>
<header class="site-header">
    <a class="site-brand" href="/"><?= View::e($appName ?? 'nullBlog') ?></a>
    <nav class="site-nav" aria-label="Primary navigation">
        <a href="/" <?= $currentPath === '/' ? 'aria-current="page"' : '' ?>>Home</a>
        <a href="/posts" <?= str_starts_with($currentPath, '/posts') ? 'aria-current="page"' : '' ?>>Content</a>
        <?php if (is_array($pluginNav)): ?>
            <?php foreach ($pluginNav as $item): ?>
                <?php if (!empty($item['href']) && !empty($item['label'])): ?>
                    <a href="<?= View::e((string) $item['href']) ?>" <?= $currentPath === $item['href'] ? 'aria-current="page"' : '' ?>><?= View::e((string) $item['label']) ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
        <a href="/about" <?= $currentPath === '/about' ? 'aria-current="page"' : '' ?>>About</a>
        <a href="/admin">Admin</a>
    </nav>
</header>
