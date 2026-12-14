<?php

declare(strict_types=1);

use App\Core\View;
?>
<section class="empty-state" role="status">
    <h2><?= View::e($title ?? 'Nothing here yet') ?></h2>
    <?php if (!empty($message)): ?>
        <p><?= View::e($message) ?></p>
    <?php endif; ?>
    <?php if (!empty($actionHref) && !empty($actionLabel)): ?>
        <p><a class="btn btn-primary" href="<?= View::e($actionHref) ?>"><?= View::e($actionLabel) ?></a></p>
    <?php endif; ?>
</section>
