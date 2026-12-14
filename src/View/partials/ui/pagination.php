<?php

declare(strict_types=1);

use App\Core\View;

$currentPage = max(1, (int) ($currentPage ?? 1));
$totalPages = max(1, (int) ($totalPages ?? 1));
$baseUrl = (string) ($baseUrl ?? '/posts');
$separator = str_contains($baseUrl, '?') ? '&' : '?';
?>
<?php if ($totalPages > 1): ?>
<nav class="pagination" aria-label="Pagination">
    <?php if ($currentPage > 1): ?>
        <a class="btn btn-sm" href="<?= View::e($baseUrl . $separator . 'page=' . ($currentPage - 1)) ?>">&larr; Previous</a>
    <?php else: ?>
        <span class="btn btn-sm is-disabled" aria-disabled="true">&larr; Previous</span>
    <?php endif; ?>

    <span class="pagination-info">Page <?= View::e((string) $currentPage) ?> of <?= View::e((string) $totalPages) ?></span>

    <?php if ($currentPage < $totalPages): ?>
        <a class="btn btn-sm" href="<?= View::e($baseUrl . $separator . 'page=' . ($currentPage + 1)) ?>">Next &rarr;</a>
    <?php else: ?>
        <span class="btn btn-sm is-disabled" aria-disabled="true">Next &rarr;</span>
    <?php endif; ?>
</nav>
<?php endif; ?>
