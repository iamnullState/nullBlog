<?php

declare(strict_types=1);

use App\Core\View;

$action = (string) ($action ?? '/posts');
$query = (string) ($query ?? '');
$placeholder = (string) ($placeholder ?? 'Search posts...');
?>
<form class="search-form" method="get" action="<?= View::e($action) ?>" role="search">
    <label class="sr-only" for="site-search">Search</label>
    <input
        id="site-search"
        class="form-input"
        type="search"
        name="q"
        value="<?= View::e($query) ?>"
        placeholder="<?= View::e($placeholder) ?>"
    >
    <button class="btn btn-primary" type="submit">Search</button>
</form>
