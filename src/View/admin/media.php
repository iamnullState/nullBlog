<?php

declare(strict_types=1);

use App\Core\Security;
use App\Core\View;
use App\Model\Post;

$items = $items ?? [];
?>
<section class="admin-card" aria-labelledby="upload-media-heading" style="margin-bottom: 1.5rem;">
    <h2 id="upload-media-heading">Upload Image</h2>
    <p>
        Images are stripped of all EXIF, GPS location, and user metadata, converted to WebP, and saved with a randomized filename.
    </p>

    <?php if (!empty($error)): ?>
        <aside class="admin-alert admin-alert-error" role="alert"><?= View::e($error) ?></aside>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <aside class="admin-alert admin-alert-success" role="status"><?= View::e($success) ?></aside>
    <?php endif; ?>

    <form class="admin-form" method="post" action="/admin/media" enctype="multipart/form-data">
        <?= Security::csrfField() ?>

        <label class="admin-field">
            <span>Image File (JPEG, PNG, GIF, WebP)</span>
            <input class="admin-input" type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" required>
        </label>

        <label class="admin-field">
            <span>Alt Text (optional)</span>
            <input class="admin-input" type="text" name="alt_text" maxlength="255" placeholder="Short description for accessibility">
        </label>

        <div>
            <button type="submit" class="admin-btn admin-btn-primary">Upload &amp; Convert to WebP</button>
        </div>
    </form>
</section>

<section aria-labelledby="media-list-heading">
    <h2 id="media-list-heading" style="margin: 0 0 1rem; font-size: 1.05rem;">Uploaded Media (<?= View::e((string) count($items)) ?>)</h2>

    <?php if ($items === []): ?>
        <section class="admin-card" role="status">
            <p>No media uploaded yet.</p>
        </section>
    <?php else: ?>
        <div class="admin-grid">
            <?php foreach ($items as $item): ?>
                <?php
                $path = (string) ($item['relative_path'] ?? '');
                $kb = number_format(((int) ($item['file_size'] ?? 0)) / 1024, 1);
                $ts = Post::formatTimestamp((string) ($item['created_at'] ?? ''));
                $alt = (string) ($item['alt_text'] ?? '');
                ?>
                <figure class="admin-card">
                    <a href="<?= View::e($path) ?>" target="_blank" rel="noopener noreferrer" aria-label="Open full image <?= View::e($alt !== '' ? $alt : (string) ($item['filename'] ?? '')) ?>">
                        <img
                            src="<?= View::e($path) ?>"
                            alt="<?= View::e($alt) ?>"
                            loading="lazy"
                            style="width: 100%; height: 150px; object-fit: cover; border-radius: 6px; border: 1px solid var(--admin-border);"
                        >
                    </a>

                    <figcaption style="display: flex; flex-direction: column; gap: 0.45rem;">
                        <p style="font-size: 0.8rem; word-break: break-all;">
                            <code><?= View::e($path) ?></code>
                        </p>

                        <p style="font-size: 0.8rem;">
                            <?= View::e((string) ($item['width'] ?? 0)) ?>&times;<?= View::e((string) ($item['height'] ?? 0)) ?>
                            &middot; <?= View::e($kb) ?> KB
                            &middot; <time datetime="<?= View::e($ts) ?>"><?= View::e($ts) ?></time>
                        </p>
                    </figcaption>

                    <form method="post" action="/admin/media/<?= View::e((string) ($item['id'] ?? 0)) ?>/delete">
                        <?= Security::csrfField() ?>
                        <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm">Delete</button>
                    </form>
                </figure>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
