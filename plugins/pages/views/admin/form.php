<?php

declare(strict_types=1);

use App\Core\Security;
use App\Core\View;

$page = $page ?? [];
$errors = $errors ?? [];
$commonTags = $commonTags ?? [];
$allPagesTree = $allPagesTree ?? [];
$excludedParentIds = $excludedParentIds ?? [];
$isEdit = !empty($isEdit);
$currentPageId = $isEdit && !empty($page['id']) ? (string) ((int) $page['id']) : 'new';
$currentParentId = isset($page['parent_id']) && $page['parent_id'] !== null && $page['parent_id'] !== ''
    ? (string) ((int) $page['parent_id'])
    : '';
$featuredMedia = is_array($page['featured_media'] ?? null) ? $page['featured_media'] : null;
$featuredMediaId = (string) ($page['featured_media_id'] ?? '');
$featuredMediaPath = (string) ($featuredMedia['relative_path'] ?? '');
$featuredMediaLabel = (string) ($featuredMedia['alt_text'] ?? $featuredMedia['filename'] ?? '');
$editorMode = ($editorMode ?? 'markdown') === 'richtext' ? 'richtext' : 'markdown';
$isRich = ($editorMode === 'richtext');

$baseSwitchUrl = $isEdit && !empty($page['id'])
    ? '/admin/pages/' . (int) $page['id'] . '/edit'
    : '/admin/pages/create';
?>
<section class="admin-card" aria-label="Page editor">
    <header style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1rem;">
        <p style="margin: 0;">
            Active Editor: <span class="admin-badge"><?= View::e($isRich ? 'Rich Text' : 'Markdown') ?></span>
        </p>
        <div class="admin-btn-group" role="group" aria-label="Switch editor mode">
            <a
                class="admin-btn <?= !$isRich ? 'admin-btn-primary' : '' ?>"
                href="<?= View::e($baseSwitchUrl . '?format=markdown') ?>"
                <?= !$isRich ? 'aria-current="true"' : '' ?>
            >Markdown</a>
            <a
                class="admin-btn <?= $isRich ? 'admin-btn-primary' : '' ?>"
                href="<?= View::e($baseSwitchUrl . '?format=richtext') ?>"
                <?= $isRich ? 'aria-current="true"' : '' ?>
            >Rich Text</a>
        </div>
    </header>

    <?php if ($errors !== []): ?>
        <aside class="admin-alert admin-alert-error" role="alert">
            <strong>Please fix the following:</strong>
            <ul style="margin: 0.4rem 0 0 1.2rem; padding: 0;">
                <?php foreach ($errors as $err): ?>
                    <li><?= View::e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </aside>
    <?php endif; ?>

    <form class="admin-form" method="post" action="<?= View::e((string) ($action ?? '/admin/pages')) ?>">
        <?= Security::csrfField() ?>
        <input type="hidden" name="content_format" value="<?= View::e($editorMode) ?>">

        <label class="admin-field">
            <span>Title</span>
            <input
                class="admin-input"
                type="text"
                name="title"
                maxlength="255"
                value="<?= View::e((string) ($page['title'] ?? '')) ?>"
                <?= !$isEdit ? 'data-auto-slug' : '' ?>
                required
            >
        </label>

        <div class="admin-grid">
            <label class="admin-field">
                <span>URL Slug (served at <code>/p/{slug}</code>)</span>
                <input
                    class="admin-input"
                    type="text"
                    name="slug"
                    maxlength="120"
                    value="<?= View::e((string) ($page['slug'] ?? '')) ?>"
                    placeholder="contact-me"
                >
            </label>

            <label class="admin-field">
                <span>Subtitle / Lead (optional)</span>
                <input
                    class="admin-input"
                    type="text"
                    name="subtitle"
                    maxlength="255"
                    value="<?= View::e((string) ($page['subtitle'] ?? '')) ?>"
                    placeholder="Short summary displayed under the page heading"
                >
            </label>
        </div>

        <div class="admin-grid">
            <div class="admin-field">
                <span>Cover / Featured Photo</span>
                <input type="hidden" name="featured_media_id" data-featured-media-input value="<?= View::e($featuredMediaId) ?>">
                <div class="featured-picker-bar" data-featured-preview-bar data-initial-path="<?= View::e($featuredMediaPath) ?>" data-initial-label="<?= View::e($featuredMediaLabel) ?>">
                    <span class="featured-picker-summary" data-featured-summary>
                        <?= $featuredMediaLabel !== '' ? View::e($featuredMediaLabel) : 'None selected' ?>
                    </span>
                    <button type="button" class="admin-btn admin-btn-icon" data-open-media-picker="featured" title="Choose cover photo" aria-label="Choose cover photo">
                        <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    </button>
                </div>
            </div>

            <label class="admin-field">
                <span>Tags (comma-separated)</span>
                <input
                    class="admin-input"
                    type="text"
                    name="tags"
                    data-tags-input
                    value="<?= View::e((string) ($page['tags_csv'] ?? '')) ?>"
                    placeholder="docs, guide, projects"
                >
                <?php if ($commonTags !== []): ?>
                    <div class="admin-tag-chips" aria-label="Commonly used tags">
                        <span class="admin-tag-chips-label">Common tags:</span>
                        <?php foreach ($commonTags as $ct): ?>
                            <button
                                type="button"
                                class="admin-tag-chip"
                                data-tag-chip="<?= View::e((string) ($ct['name'] ?? '')) ?>"
                            ><?= View::e((string) ($ct['name'] ?? '')) ?> (<?= View::e((string) ($ct['usage_count'] ?? 0)) ?>)</button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </label>
        </div>

        <div class="admin-grid page-nav-grid">
            <div class="page-nav-controls">
                <label class="admin-field">
                    <span>Status</span>
                    <select class="admin-select" name="status">
                        <option value="draft" <?= (($page['status'] ?? 'draft') === 'draft') ? 'selected' : '' ?>>Draft</option>
                        <option value="published" <?= (($page['status'] ?? '') === 'published') ? 'selected' : '' ?>>Published</option>
                    </select>
                </label>

                <div class="admin-field" style="margin-top: 0.75rem;">
                    <span>Site Navigation</span>
                    <label style="display: inline-flex; align-items: center; gap: 0.45rem; font-size: 0.88rem; cursor: pointer;">
                        <input type="checkbox" name="show_in_nav" value="1" <?= !empty($page['show_in_nav']) ? 'checked' : '' ?>>
                        <span>Show in public navigation</span>
                    </label>
                </div>

                <label class="admin-field" style="margin-top: 0.75rem;">
                    <span>Parent Page (optional)</span>
                    <select class="admin-select" name="parent_id" data-page-parent-select>
                        <option value="">— None (Top-level page) —</option>
                        <?php foreach ($allPagesTree as $item): ?>
                            <?php
                            $itemId = (int) ($item['id'] ?? 0);
                            if ($itemId <= 0 || in_array($itemId, $excludedParentIds, true)) {
                                continue;
                            }
                            $depth = max(0, (int) ($item['depth'] ?? 0));
                            $indent = $depth > 0 ? str_repeat('— ', $depth) : '';
                            ?>
                            <option value="<?= View::e((string) $itemId) ?>" <?= $currentParentId === (string) $itemId ? 'selected' : '' ?>>
                                <?= View::e($indent . (string) ($item['title'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small style="color: var(--admin-muted);">Use the drag-and-drop list on the right to reorder or nest parent/child pages.</small>
                </label>

                <input type="hidden" name="nav_order" data-page-order-input value="<?= View::e((string) ($page['nav_order'] ?? 0)) ?>">
                <input type="hidden" name="nav_tree_json" data-page-tree-input value="">
            </div>

            <div class="admin-field">
                <span>Page Order &amp; Hierarchy (drag to reorder, ←/→ to nest)</span>
                <div
                    class="page-order-editor"
                    data-page-order-editor
                    data-current-page-id="<?= View::e($currentPageId) ?>"
                >
                    <ul class="page-order-list" data-page-order-list aria-label="Draggable page order list">
                        <?php
                        $treeItems = $allPagesTree;
                        $hasCurrent = false;
                        foreach ($treeItems as $t) {
                            if ((string) ((int) ($t['id'] ?? 0)) === $currentPageId) {
                                $hasCurrent = true;
                                break;
                            }
                        }
                        if (!$hasCurrent) {
                            $treeItems[] = [
                                'id'          => 'new',
                                'title'       => trim((string) ($page['title'] ?? '')) !== '' ? (string) $page['title'] : 'Untitled Page (this page)',
                                'parent_id'   => $currentParentId !== '' ? (int) $currentParentId : null,
                                'depth'       => $currentParentId !== '' ? 1 : 0,
                                'show_in_nav' => !empty($page['show_in_nav']) ? 1 : 0,
                                'status'      => (string) ($page['status'] ?? 'draft'),
                            ];
                        }
                        ?>
                        <?php foreach ($treeItems as $item): ?>
                            <?php
                            $itemIdStr = (string) ($item['id'] ?? 'new');
                            $isCurrent = ($itemIdStr === $currentPageId);
                            $itemDepth = max(0, min(4, (int) ($item['depth'] ?? 0)));
                            $itemTitle = (string) ($item['title'] ?? 'Untitled');
                            $inNav = !empty($item['show_in_nav']);
                            ?>
                            <li
                                class="page-order-item<?= $isCurrent ? ' is-current' : '' ?>"
                                draggable="true"
                                data-page-id="<?= View::e($itemIdStr) ?>"
                                data-depth="<?= View::e((string) $itemDepth) ?>"
                                style="--depth: <?= View::e((string) $itemDepth) ?>;"
                            >
                                <span class="page-order-handle" title="Drag to reorder" aria-hidden="true">
                                    <svg class="admin-icon" viewBox="0 0 24 24"><circle cx="9" cy="6" r="1.2"/><circle cx="15" cy="6" r="1.2"/><circle cx="9" cy="12" r="1.2"/><circle cx="15" cy="12" r="1.2"/><circle cx="9" cy="18" r="1.2"/><circle cx="15" cy="18" r="1.2"/></svg>
                                </span>
                                <span class="page-order-title"<?= $isCurrent ? ' data-current-page-label' : '' ?>>
                                    <?= View::e($itemTitle) ?>
                                </span>
                                <span class="page-order-badges">
                                    <?php if ($isCurrent): ?>
                                        <span class="admin-badge">Editing</span>
                                    <?php elseif ($inNav): ?>
                                        <span class="admin-badge">Nav</span>
                                    <?php endif; ?>
                                </span>
                                <span class="page-order-actions">
                                    <button type="button" class="admin-btn admin-btn-icon page-order-btn" data-page-outdent title="Move up a level (outdent)" aria-label="Outdent page">
                                        <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                                    </button>
                                    <button type="button" class="admin-btn admin-btn-icon page-order-btn" data-page-indent title="Make child of page above (indent)" aria-label="Indent page">
                                        <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                                    </button>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>

        <div class="admin-field">
            <span id="page-content-label">Content</span>
            <div class="editor-wrap" data-editor-mode="<?= View::e($editorMode) ?>">
                <div class="editor-toolbar" role="toolbar" aria-label="Page content formatting">
                    <?php if ($isRich): ?>
                        <button type="button" data-cmd="bold" title="Bold" aria-label="Bold"><svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4h8a4 4 0 0 1 0 8H6z"/><path d="M6 12h9a4 4 0 0 1 0 8H6z"/></svg></button>
                        <button type="button" data-cmd="italic" title="Italic" aria-label="Italic"><svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><line x1="19" y1="4" x2="10" y2="4"/><line x1="14" y1="20" x2="5" y2="20"/><line x1="15" y1="4" x2="9" y2="20"/></svg></button>
                        <button type="button" data-cmd="formatBlock" data-val="h2" title="Heading 2" aria-label="Heading 2">H2</button>
                        <button type="button" data-cmd="formatBlock" data-val="h3" title="Heading 3" aria-label="Heading 3">H3</button>
                        <button type="button" data-cmd="formatBlock" data-val="blockquote" title="Blockquote" aria-label="Blockquote"><svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21c3 0 7-1 7-8V5H3v8h4c0 5-4 5-4 5"/><path d="M14 21c3 0 7-1 7-8V5h-7v8h4c0 5-4 5-4 5"/></svg></button>
                        <button type="button" data-cmd="insertUnorderedList" title="Bulleted list" aria-label="Bulleted list"><svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg></button>
                        <button type="button" data-cmd="createLink" title="Link" aria-label="Insert link"><svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg></button>
                        <button type="button" data-cmd="insertImage" title="Insert image" aria-label="Insert image"><svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></button>
                    <?php else: ?>
                        <button type="button" data-md="bold" title="Bold" aria-label="Bold"><svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4h8a4 4 0 0 1 0 8H6z"/><path d="M6 12h9a4 4 0 0 1 0 8H6z"/></svg></button>
                        <button type="button" data-md="italic" title="Italic" aria-label="Italic"><svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><line x1="19" y1="4" x2="10" y2="4"/><line x1="14" y1="20" x2="5" y2="20"/><line x1="15" y1="4" x2="9" y2="20"/></svg></button>
                        <button type="button" data-md="h2" title="Heading 2" aria-label="Heading 2">H2</button>
                        <button type="button" data-md="quote" title="Blockquote" aria-label="Blockquote"><svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21c3 0 7-1 7-8V5H3v8h4c0 5-4 5-4 5"/><path d="M14 21c3 0 7-1 7-8V5h-7v8h4c0 5-4 5-4 5"/></svg></button>
                        <button type="button" data-md="list" title="List" aria-label="Bulleted list"><svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg></button>
                        <button type="button" data-md="code" title="Code block" aria-label="Code block"><svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg></button>
                        <button type="button" data-md="link" title="Link" aria-label="Insert link"><svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg></button>
                        <button type="button" data-md="image" title="Insert image" aria-label="Insert image"><svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></button>
                    <?php endif; ?>
                </div>
                <?php if ($isRich): ?>
                    <div class="editor-surface" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="page-content-label"></div>
                <?php endif; ?>
                <textarea
                    class="admin-textarea <?= $isRich ? 'editor-hidden' : '' ?>"
                    name="content"
                    aria-labelledby="page-content-label"
                    <?= $isRich ? '' : 'required' ?>
                ><?= View::e((string) ($page['content'] ?? '')) ?></textarea>
            </div>
            <small data-word-counter style="color: var(--admin-muted); font-size: 0.78rem; margin-top: 0.25rem;" aria-live="polite">0 words · 1 min read</small>
        </div>

        <footer style="display: flex; gap: 0.75rem; align-items: center;">
            <button type="submit" class="admin-btn admin-btn-primary"><?= $isEdit ? 'Update Page' : 'Create Page' ?></button>
            <a class="admin-btn" href="/admin/pages">Cancel</a>
        </footer>
    </form>
</section>

<div class="offcanvas-backdrop" data-media-offcanvas-backdrop hidden></div>
<aside class="offcanvas-panel" data-media-offcanvas role="dialog" aria-modal="true" aria-labelledby="offcanvas-media-title" aria-hidden="true">
    <header class="offcanvas-header">
        <div>
            <h2 id="offcanvas-media-title" style="margin: 0; font-size: 1.05rem;">Media Library</h2>
            <p style="margin: 0.15rem 0 0; font-size: 0.8rem; color: var(--admin-muted);">Newest uploads first.</p>
        </div>
        <div class="admin-btn-group">
            <button type="button" class="admin-btn admin-btn-icon" data-media-offcanvas-refresh title="Refresh media" aria-label="Refresh media">
                <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
            </button>
            <button type="button" class="admin-btn admin-btn-icon" data-media-offcanvas-close title="Close media panel" aria-label="Close media panel">
                <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
    </header>
    <div class="offcanvas-body">
        <section class="offcanvas-featured-section" data-offcanvas-featured aria-labelledby="offcanvas-featured-heading">
            <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                <h3 id="offcanvas-featured-heading" style="margin: 0; font-size: 0.9rem;">Cover / Featured Photo</h3>
                <button type="button" class="admin-btn admin-btn-icon" data-featured-clear title="Clear cover photo" aria-label="Clear cover photo" hidden>
                    <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </header>
            <div data-offcanvas-featured-slot aria-live="polite">
                <p class="offcanvas-featured-empty">No cover photo selected.</p>
            </div>
        </section>

        <hr class="offcanvas-divider">

        <section aria-labelledby="offcanvas-selection-heading">
            <h3 id="offcanvas-selection-heading" style="margin: 0 0 0.65rem; font-size: 0.9rem;">Insert Image</h3>

            <fieldset class="offcanvas-img-options" data-image-insert-options>
                <legend>Insert Image Flags</legend>

                <label class="offcanvas-opt-check">
                    <input type="checkbox" data-img-flag="fluid" checked>
                    <span>Fluid (<code>img-fluid</code>)</span>
                </label>

                <div class="offcanvas-opt-grid">
                    <label class="admin-field">
                        <span>Size</span>
                        <select class="admin-select" data-img-flag="size">
                            <option value="size-small">Small</option>
                            <option value="size-normal" selected>Normal</option>
                            <option value="size-large">Large</option>
                            <option value="size-full">Full</option>
                        </select>
                    </label>

                    <label class="admin-field">
                        <span>Placement</span>
                        <select class="admin-select" data-img-flag="placement">
                            <option value="align-left">Left</option>
                            <option value="align-center" selected>Center</option>
                            <option value="align-right">Right</option>
                        </select>
                    </label>

                    <label class="admin-field">
                        <span>Float</span>
                        <select class="admin-select" data-img-flag="float">
                            <option value="float-none" selected>None</option>
                            <option value="float-left">Float Left</option>
                            <option value="float-right">Float Right</option>
                        </select>
                    </label>
                </div>
            </fieldset>

            <div data-media-offcanvas-body></div>
        </section>
    </div>
</aside>
