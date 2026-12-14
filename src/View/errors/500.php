<?php

declare(strict_types=1);

use App\Core\View;
?>
<section aria-labelledby="error-heading">
    <h1 id="error-heading">500 &mdash; Internal Server Error</h1>
    <p><?= View::e($message ?? 'An unexpected error occurred.') ?></p>
    <p><a class="btn btn-sm" href="/">&larr; Return home</a></p>
</section>
