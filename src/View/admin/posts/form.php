<?php

declare(strict_types=1);

use App\Core\Hooks;
use App\Core\Security;
use App\Core\View;

$post = $post ?? [];
$errors = $errors ?? [];
$categories = $categories ?? [];
$commonTags = $commonTags ?? [];
$featuredMedia = is_array($post['featured_media'] ?? null) ? $post['featured_media'] : null;
$featuredMediaId = (string) ($post['featured_media_id'] ?? '');
$featuredMediaPath = (string) ($featuredMedia['relative_path'] ?? '');
$featuredMediaLabel = (string) ($featuredMedia['alt_text'] ?? $featuredMedia['filename'] ?? '');
$editorMode = ($editorMode ?? 'markdown') === 'richtext' ? 'richtext' : 'markdown';
$isRich = ($editorMode === 'richtext');
?>
<section class="admin-card" aria-label="Post editor">
    <header style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
        <p style="margin: 0;">
            Active Editor: <span class="admin-badge"><?= View::e($isRich ? 'Rich Text' : 'Markdown') ?></span>
        </p>
        <a class="admin-btn admin-btn-icon" href="/admin/settings" title="Change Editor Preference" aria-label="Change Editor Preference">
            <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
        </a>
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

    <form class="admin-form" method="post" action="<?= View::e($action ?? '/admin/posts') ?>">
        <?= Security::csrfField() ?>
        <input type="hidden" name="content_format" value="<?= View::e($editorMode) ?>">

        <label class="admin-field">
            <span>Title</span>
            <input class="admin-input" type="text" name="title" maxlength="255" value="<?= View::e((string) ($post['title'] ?? '')) ?>" <?= empty($isEdit) ? 'data-auto-slug' : '' ?> required>
        </label>

        <label class="admin-field">
            <span>Subject (optional)</span>
            <input class="admin-input" type="text" name="subject" maxlength="255" value="<?= View::e((string) ($post['subject'] ?? '')) ?>">
        </label>

        <label class="admin-field">
            <span>URL Slug (optional; auto-generated from title if blank)</span>
            <input class="admin-input" type="text" name="slug" maxlength="120" value="<?= View::e((string) ($post['slug'] ?? '')) ?>" placeholder="my-blog-post">
        </label>

        <div class="admin-grid">
            <label class="admin-field">
                <span>Category</span>
                <select class="admin-select" name="category_id">
                    <option value="">— None —</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= View::e((string) $cat['id']) ?>" <?= ((string) ($post['category_id'] ?? '') === (string) $cat['id']) ? 'selected' : '' ?>>
                            <?= View::e((string) $cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <div class="admin-field">
                <span>Featured Photo</span>
                <input type="hidden" name="featured_media_id" data-featured-media-input value="<?= View::e($featuredMediaId) ?>">
                <div class="featured-picker-bar" data-featured-preview-bar data-initial-path="<?= View::e($featuredMediaPath) ?>" data-initial-label="<?= View::e($featuredMediaLabel) ?>">
                    <span class="featured-picker-summary" data-featured-summary>
                        <?= $featuredMediaLabel !== '' ? View::e($featuredMediaLabel) : 'None selected' ?>
                    </span>
                    <button type="button" class="admin-btn admin-btn-icon" data-open-media-picker="featured" title="Choose featured photo" aria-label="Choose featured photo">
                        <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <div class="admin-grid">
            <label class="admin-field">
                <span>Tags (comma-separated)</span>
                <input class="admin-input" type="text" name="tags" data-tags-input value="<?= View::e((string) ($post['tags_csv'] ?? '')) ?>" placeholder="php, blog, updates">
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

            <label class="admin-field">
                <span>Status</span>
                <select class="admin-select" name="status">
                    <option value="draft" <?= (($post['status'] ?? 'draft') === 'draft') ? 'selected' : '' ?>>Draft</option>
                    <option value="published" <?= (($post['status'] ?? '') === 'published') ? 'selected' : '' ?>>Published</option>
                </select>
                <label style="display: inline-flex; align-items: center; gap: 0.45rem; margin-top: 0.4rem; font-size: 0.84rem; cursor: pointer;">
                    <input type="checkbox" name="is_pinned" value="1" <?= !empty($post['is_pinned']) ? 'checked' : '' ?>>
                    <span>Pin post to top of blog</span>
                </label>
            </label>
        </div>

        <div class="admin-field">
            <span id="sub-content-label">Sub-Content (summary / lead)</span>
            <div class="editor-wrap" data-editor-mode="<?= View::e($editorMode) ?>">
                <div class="editor-toolbar" role="toolbar" aria-label="Sub-content formatting">
                    <?php if ($isRich): ?>
                        <button type="button" data-cmd="bold" title="Bold" aria-label="Bold"><svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4h8a4 4 0 0 1 0 8H6z"/><path d="M6 12h9a4 4 0 0 1 0 8H6z"/></svg></button>
                        <button type="button" data-cmd="italic" title="Italic" aria-label="Italic"><svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><line x1="19" y1="4" x2="10" y2="4"/><line x1="14" y1="20" x2="5" y2="20"/><line x1="15" y1="4" x2="9" y2="20"/></svg></button>
                        <button type="button" data-cmd="createLink" title="Link" aria-label="Insert link"><svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg></button>
                    <?php else: ?>
                        <button type="button" data-md="bold" title="Bold" aria-label="Bold"><svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4h8a4 4 0 0 1 0 8H6z"/><path d="M6 12h9a4 4 0 0 1 0 8H6z"/></svg></button>
                        <button type="button" data-md="italic" title="Italic" aria-label="Italic"><svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><line x1="19" y1="4" x2="10" y2="4"/><line x1="14" y1="20" x2="5" y2="20"/><line x1="15" y1="4" x2="9" y2="20"/></svg></button>
                        <button type="button" data-md="link" title="Link" aria-label="Insert link"><svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg></button>
                    <?php endif; ?>
                </div>
                <?php if ($isRich): ?>
                    <div class="editor-surface editor-surface-sm" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="sub-content-label"></div>
                <?php endif; ?>
                <textarea
                    class="admin-textarea <?= $isRich ? 'editor-hidden' : '' ?>"
                    style="min-height: 90px;"
                    name="sub_content"
                    aria-labelledby="sub-content-label"
                ><?= View::e((string) ($post['sub_content'] ?? '')) ?></textarea>
            </div>
        </div>

        <div class="admin-field">
            <span id="content-label">Content</span>
            <div class="editor-wrap" data-editor-mode="<?= View::e($editorMode) ?>">
                <div class="editor-toolbar" role="toolbar" aria-label="Post content formatting">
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
                    <div class="editor-surface" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="content-label"></div>
                <?php endif; ?>
                <textarea
                    class="admin-textarea <?= $isRich ? 'editor-hidden' : '' ?>"
                    name="content"
                    aria-labelledby="content-label"
                    <?= $isRich ? '' : 'required' ?>
                ><?= View::e((string) ($post['content'] ?? '')) ?></textarea>
            </div>
            <small data-word-counter style="color: var(--admin-muted); font-size: 0.78rem; margin-top: 0.25rem;" aria-live="polite">0 words · 1 min read</small>
        </div>

        <?php Hooks::doAction('admin.post.form.fields', $post); ?>

        <footer style="display: flex; gap: 0.75rem;">
            <button type="submit" class="admin-btn admin-btn-primary"><?= !empty($isEdit) ? 'Update Post' : 'Create Post' ?></button>
            <a class="admin-btn" href="/admin/posts">Cancel</a>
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
                <h3 id="offcanvas-featured-heading" style="margin: 0; font-size: 0.9rem;">Featured Photo</h3>
                <button type="button" class="admin-btn admin-btn-icon" data-featured-clear title="Clear featured photo" aria-label="Clear featured photo" hidden>
                    <svg class="admin-icon" viewBox="0 0 24 24" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </header>
            <div data-offcanvas-featured-slot aria-live="polite">
                <p class="offcanvas-featured-empty">No featured photo selected.</p>
            </div>
        </section>

        <hr class="offcanvas-divider">

        <section aria-labelledby="offcanvas-selection-heading">
            <h3 id="offcanvas-selection-heading" style="margin: 0 0 0.65rem; font-size: 0.9rem;">Media Selection</h3>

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

            <div data-media-offcanvas-body aria-live="polite">
                <p class="offcanvas-status">Loading media...</p>
            </div>
        </section>
    </div>
</aside>
