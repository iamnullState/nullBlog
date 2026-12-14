<?php

declare(strict_types=1);

use App\Core\Hooks;
use App\Core\View;
?>
<footer class="site-footer">
    <span>&copy; <?= date('Y') ?> <?= View::e($appName ?? 'nullBlog') ?></span>
    <nav aria-label="Footer navigation" class="cluster">
        <a href="/policies">Policies</a>
        <?php Hooks::doAction('frontend.footer.links'); ?>
    </nav>
</footer>
