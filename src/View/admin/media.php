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
            <button type="submit" class="admin-btn admin-btn-primary">
                <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4H3v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <span>Upload</span>
            </button>
        </div>
    </form>
</section>

<section aria-labelledby="media-list-heading">
    <h2 id="media-list-heading" style="margin: 0 0 1rem; font-size: 1.05rem;">Uploaded Media (<?= View::e((string) ($totalMedia ?? count($items))) ?>)</h2>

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
                            style="width: 100%; height: 150px; object-fit: cover; border: 1px solid var(--admin-border); display: block;"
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

                    <form method="post" action="/admin/media/<?= View::e((string) ($item['id'] ?? 0)) ?>" style="display: flex; gap: 0.35rem; align-items: center; margin: 0;">
                        <?= Security::csrfField() ?>
                        <input
                            class="admin-input"
                            type="text"
                            name="alt_text"
                            maxlength="255"
                            value="<?= View::e($alt) ?>"
                            placeholder="Alt text..."
                            aria-label="Alt text for <?= View::e((string) ($item['filename'] ?? 'image')) ?>"
                            style="font-size: 0.8rem; padding: 0.3rem 0.45rem;"
                        >
                        <button type="submit" class="admin-btn admin-btn-primary admin-btn-icon" title="Save alt text" aria-label="Save alt text">
                            <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        </button>
                        <button type="submit" form="delete-media-<?= View::e((string) ($item['id'] ?? 0)) ?>" class="admin-btn admin-btn-danger admin-btn-icon" data-confirm="Delete this image permanently?" title="Delete image" aria-label="Delete <?= View::e($alt !== '' ? $alt : (string) ($item['filename'] ?? 'image')) ?>">
                            <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                        </button>
                    </form>

                    <form id="delete-media-<?= View::e((string) ($item['id'] ?? 0)) ?>" method="post" action="/admin/media/<?= View::e((string) ($item['id'] ?? 0)) ?>/delete" hidden>
                        <?= Security::csrfField() ?>
                    </form>
                </figure>
            <?php endforeach; ?>
        </div>

        <?php if (($totalPages ?? 1) > 1): ?>
            <?php $cp = max(1, (int) ($currentPage ?? 1)); $tp = max(1, (int) ($totalPages ?? 1)); ?>
            <nav class="admin-pagination" aria-label="Media pagination">
                <?php if ($cp > 1): ?>
                    <a class="admin-btn admin-btn-sm" href="/admin/media?page=<?= View::e((string) ($cp - 1)) ?>">&larr; Prev</a>
                <?php else: ?>
                    <span class="admin-btn admin-btn-sm is-disabled" aria-disabled="true">&larr; Prev</span>
                <?php endif; ?>
                <span class="admin-pagination-info">Page <?= View::e((string) $cp) ?> of <?= View::e((string) $tp) ?></span>
                <?php if ($cp < $tp): ?>
                    <a class="admin-btn admin-btn-sm" href="/admin/media?page=<?= View::e((string) ($cp + 1)) ?>">Next &rarr;</a>
                <?php else: ?>
                    <span class="admin-btn admin-btn-sm is-disabled" aria-disabled="true">Next &rarr;</span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
