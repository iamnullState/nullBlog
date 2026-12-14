<?php

declare(strict_types=1);

use App\Core\Security;
use App\Core\View;
?>
<p style="margin-top: 0; color: var(--admin-muted);">
    Select a theme for the public frontend. Themes can provide custom CSS and override any template in <code>themes/&lt;slug&gt;/views/</code>.
</p>

<section class="admin-grid" aria-label="Available themes">
    <?php foreach ($themes as $slug => $meta): ?>
        <?php $isActive = ($slug === $siteTheme); ?>
        <article class="admin-card">
            <header style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                <h2><?= View::e($meta['name']) ?></h2>
                <?php if ($isActive): ?>
                    <span class="admin-badge" aria-label="Active theme">Active</span>
                <?php endif; ?>
            </header>

            <p><?= View::e($meta['description']) ?></p>

            <p style="font-size: 0.8rem;">
                Slug: <code><?= View::e($slug) ?></code> &middot; v<?= View::e($meta['version']) ?>
            </p>

            <footer>
                <?php if ($isActive): ?>
                    <button type="button" class="admin-btn" disabled aria-disabled="true">Currently Active</button>
                <?php else: ?>
                    <form method="post" action="/admin/themes">
                        <?= Security::csrfField() ?>
                        <input type="hidden" name="theme" value="<?= View::e($slug) ?>">
                        <button type="submit" class="admin-btn admin-btn-primary">Activate</button>
                    </form>
                <?php endif; ?>
            </footer>
        </article>
    <?php endforeach; ?>
</section>
