<?php

declare(strict_types=1);

use App\Core\View;

$rawVariant = $variant ?? 'default';
$variant = in_array($rawVariant, ['default', 'accent', 'muted'], true) ? $rawVariant : 'default';
$class = 'badge' . ($variant !== 'default' ? ' badge-' . $variant : '');
?>
<?php if (!empty($href)): ?>
    <a class="<?= View::e($class) ?>" href="<?= View::e($href) ?>"><?= View::e($label ?? '') ?></a>
<?php else: ?>
    <span class="<?= View::e($class) ?>"><?= View::e($label ?? '') ?></span>
<?php endif; ?>
