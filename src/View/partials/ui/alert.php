<?php

declare(strict_types=1);

use App\Core\View;

$rawType = $type ?? 'info';
$type = in_array($rawType, ['info', 'success', 'warning', 'error'], true) ? $rawType : 'info';
$role = in_array($type, ['warning', 'error'], true) ? 'alert' : 'status';
?>
<aside class="alert alert-<?= View::e($type) ?>" role="<?= View::e($role) ?>">
    <?php if (!empty($title)): ?>
        <strong><?= View::e($title) ?>:</strong>
    <?php endif; ?>
    <?= View::e($message ?? '') ?>
</aside>
