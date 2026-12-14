<?php

declare(strict_types=1);

use App\Core\View;
?>
<section aria-labelledby="error-heading">
    <h1 id="error-heading">404 &mdash; Page Not Found</h1>
    <p><?= View::e($message ?? 'The requested page could not be found.') ?></p>
    <?php if (!empty($path)): ?>
        <p><code><?= View::e($path) ?></code></p>
    <?php endif; ?>
    <p><a class="btn btn-sm" href="/">&larr; Return home</a></p>
</section>
