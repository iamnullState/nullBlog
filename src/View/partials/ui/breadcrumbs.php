<?php

declare(strict_types=1);

use App\Core\View;

/** @var array<int, array{label: string, href?: string|null}> $items */
$items = $items ?? [];
?>
<?php if ($items !== []): ?>
<nav class="breadcrumbs" aria-label="Breadcrumb">
    <ol>
        <?php foreach ($items as $index => $item): ?>
            <?php $isLast = ($index === count($items) - 1); ?>
            <li>
                <?php if (!$isLast && !empty($item['href'])): ?>
                    <a href="<?= View::e($item['href']) ?>"><?= View::e($item['label']) ?></a>
                <?php else: ?>
                    <span aria-current="page"><?= View::e($item['label']) ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
<?php endif; ?>
