<?php

declare(strict_types=1);

use App\Core\View;

$steps = $steps ?? [];
?>
<section class="admin-card" aria-label="Installation summary">
    <aside class="admin-alert admin-alert-success" role="status">
        Installation finished and <code>/install</code> is now locked.
    </aside>

    <h2>Completed Steps</h2>
    <ul style="margin: 0 0 1rem 1.25rem; padding: 0;">
        <?php foreach ($steps as $step): ?>
            <li><?= View::e($step) ?></li>
        <?php endforeach; ?>
    </ul>

    <nav style="display: flex; gap: 0.75rem; flex-wrap: wrap;" aria-label="Next steps">
        <a class="admin-btn admin-btn-primary" href="/admin/login">Go to Admin Login</a>
        <a class="admin-btn" href="/">View Blog Frontend</a>
    </nav>
</section>
