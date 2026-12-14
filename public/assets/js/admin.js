(() => {
    const STORAGE_KEY = 'nullblog_color_mode';
    const root = document.documentElement;

    function getPreferredMode() {
        try {
            const saved = localStorage.getItem(STORAGE_KEY);
            if (saved === 'light' || saved === 'dark') {
                return saved;
            }
        } catch (_) {
            // Ignore storage access errors
        }

        return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches
            ? 'dark'
            : 'light';
    }

    function applyMode(mode) {
        root.setAttribute('data-color-mode', mode);
        document.querySelectorAll('[data-color-mode-toggle]').forEach((btn) => {
            const next = mode === 'dark' ? 'light' : 'dark';
            btn.setAttribute('aria-pressed', mode === 'dark' ? 'true' : 'false');
            btn.setAttribute('title', `Switch to ${next} mode`);
            btn.textContent = mode === 'dark' ? 'Light Mode' : 'Dark Mode';
        });
    }

    function toggleMode() {
        const current = root.getAttribute('data-color-mode') || getPreferredMode();
        const next = current === 'dark' ? 'light' : 'dark';
        try {
            localStorage.setItem(STORAGE_KEY, next);
        } catch (_) {
            // Ignore storage access errors
        }
        applyMode(next);
    }

    document.addEventListener('DOMContentLoaded', () => {
        applyMode(getPreferredMode());

        document.querySelectorAll('[data-color-mode-toggle]').forEach((btn) => {
            btn.addEventListener('click', toggleMode);
        });

        document.querySelectorAll('[data-theme-select]').forEach((select) => {
            select.addEventListener('change', () => {
                if (select.form) {
                    select.form.submit();
                }
            });
        });
    });
})();

(() => {
    let mediaDrawer = null;

    function createMediaDrawer() {
        const panel = document.querySelector('[data-media-offcanvas]');
        const backdrop = document.querySelector('[data-media-offcanvas-backdrop]');
        const body = document.querySelector('[data-media-offcanvas-body]');
        const closeBtn = document.querySelector('[data-media-offcanvas-close]');
        const refreshBtn = document.querySelector('[data-media-offcanvas-refresh]');
        const featuredSlot = document.querySelector('[data-offcanvas-featured-slot]');
        const clearFeaturedBtn = document.querySelector('[data-featured-clear]');
        const featuredInput = document.querySelector('[data-featured-media-input]');
        const featuredBar = document.querySelector('[data-featured-preview-bar]');
        const featuredSummary = document.querySelector('[data-featured-summary]');

        if (!panel || !backdrop || !body) {
            return null;
        }

        let onInsertCallback = null;
        let mode = 'insert';
        let loadedItems = [];
        let currentFeatured = null;
        let lastFocused = null;

        if (featuredInput && featuredInput.value && featuredBar) {
            const initPath = featuredBar.getAttribute('data-initial-path') || '';
            const initLabel = featuredBar.getAttribute('data-initial-label') || '';
            if (initPath) {
                currentFeatured = {
                    id: Number(featuredInput.value),
                    relative_path: initPath,
                    alt_text: initLabel,
                    filename: initLabel,
                };
            }
        }

        const getImageFlags = () => {
            const flags = [];
            const fluid = document.querySelector('[data-img-flag="fluid"]');
            const size = document.querySelector('[data-img-flag="size"]');
            const placement = document.querySelector('[data-img-flag="placement"]');
            const floatSel = document.querySelector('[data-img-flag="float"]');

            if (fluid && fluid.checked) {
                flags.push('img-fluid');
            }
            if (size && size.value) {
                flags.push(size.value);
            }
            if (placement && placement.value) {
                flags.push(placement.value);
            }
            if (floatSel && floatSel.value) {
                flags.push(floatSel.value);
            }

            return flags;
        };

        const close = () => {
            panel.classList.remove('is-open');
            panel.setAttribute('aria-hidden', 'true');
            backdrop.hidden = true;
            onInsertCallback = null;
            if (lastFocused && typeof lastFocused.focus === 'function') {
                lastFocused.focus();
                lastFocused = null;
            }
        };

        const renderFeaturedSlot = () => {
            if (featuredSummary) {
                featuredSummary.textContent = currentFeatured
                    ? (currentFeatured.alt_text || currentFeatured.filename)
                    : 'None selected';
            }

            if (clearFeaturedBtn) {
                clearFeaturedBtn.hidden = !currentFeatured;
            }

            if (!featuredSlot) {
                return;
            }

            featuredSlot.textContent = '';

            if (!currentFeatured) {
                const empty = document.createElement('p');
                empty.className = 'offcanvas-featured-empty';
                empty.textContent = 'No featured photo selected.';
                featuredSlot.appendChild(empty);
                return;
            }

            const preview = document.createElement('figure');
            preview.className = 'offcanvas-featured-card';

            const img = document.createElement('img');
            img.className = 'offcanvas-featured-thumb';
            img.src = currentFeatured.relative_path;
            img.alt = currentFeatured.alt_text || currentFeatured.filename;

            const info = document.createElement('figcaption');
            info.className = 'offcanvas-media-meta';
            const title = document.createElement('div');
            title.className = 'offcanvas-media-title';
            title.textContent = currentFeatured.alt_text || currentFeatured.filename;
            info.appendChild(title);

            preview.appendChild(img);
            preview.appendChild(info);
            featuredSlot.appendChild(preview);
        };

        const setFeatured = (item) => {
            currentFeatured = item;
            if (featuredInput) {
                featuredInput.value = item ? String(item.id) : '';
            }
            renderFeaturedSlot();
            if (loadedItems.length > 0) {
                renderCards(loadedItems);
            }
        };

        if (clearFeaturedBtn) {
            clearFeaturedBtn.addEventListener('click', () => setFeatured(null));
        }

        const renderCards = (items) => {
            loadedItems = Array.isArray(items) ? items : [];
            body.textContent = '';

            // Hydrate currentFeatured from loaded items if only ID was set
            if (featuredInput && featuredInput.value && !currentFeatured) {
                const match = loadedItems.find((i) => String(i.id) === featuredInput.value);
                if (match) {
                    currentFeatured = match;
                    renderFeaturedSlot();
                }
            }

            if (loadedItems.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'offcanvas-status';
                const p = document.createElement('p');
                p.textContent = 'No uploaded media yet.';
                const link = document.createElement('a');
                link.href = '/admin/media';
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                link.className = 'admin-btn admin-btn-primary admin-btn-sm';
                link.textContent = 'Open Media Library';
                empty.appendChild(p);
                empty.appendChild(link);
                body.appendChild(empty);
                return;
            }

            const grid = document.createElement('div');
            grid.className = 'offcanvas-media-grid';

            loadedItems.forEach((item) => {
                const isFeatured = currentFeatured && Number(currentFeatured.id) === Number(item.id);
                const card = document.createElement('article');
                card.className = 'offcanvas-media-card' + (isFeatured ? ' is-featured' : '');

                const img = document.createElement('img');
                img.className = 'offcanvas-media-thumb';
                img.src = item.relative_path;
                img.alt = item.alt_text || item.filename;
                img.loading = 'lazy';

                const meta = document.createElement('div');
                meta.className = 'offcanvas-media-meta';

                const title = document.createElement('div');
                title.className = 'offcanvas-media-title';
                title.textContent = item.alt_text || item.filename;

                const dims = document.createElement('div');
                dims.className = 'offcanvas-media-sub';
                const kb = ((item.file_size || 0) / 1024).toFixed(1);
                dims.textContent = `${item.width}x${item.height} · ${kb} KB`;

                meta.appendChild(title);
                meta.appendChild(dims);

                const actions = document.createElement('div');
                actions.className = 'offcanvas-media-actions';

                if (mode === 'insert' && typeof onInsertCallback === 'function') {
                    const insertBtn = document.createElement('button');
                    insertBtn.type = 'button';
                    insertBtn.className = 'admin-btn admin-btn-primary admin-btn-sm';
                    insertBtn.textContent = 'Insert Image';
                    insertBtn.addEventListener('click', () => {
                        onInsertCallback(item, getImageFlags());
                        close();
                    });
                    actions.appendChild(insertBtn);
                }

                const featBtn = document.createElement('button');
                featBtn.type = 'button';
                featBtn.className = isFeatured
                    ? 'admin-btn admin-btn-sm'
                    : (mode === 'featured' ? 'admin-btn admin-btn-primary admin-btn-sm' : 'admin-btn admin-btn-sm');
                featBtn.textContent = isFeatured ? 'Featured' : 'Set Featured';
                featBtn.disabled = Boolean(isFeatured);
                featBtn.addEventListener('click', () => {
                    setFeatured(item);
                });
                actions.appendChild(featBtn);

                card.appendChild(img);
                card.appendChild(meta);
                card.appendChild(actions);
                grid.appendChild(card);
            });

            body.appendChild(grid);
        };

        const loadMedia = async () => {
            body.textContent = '';
            const loading = document.createElement('p');
            loading.className = 'offcanvas-status';
            loading.textContent = 'Loading media...';
            body.appendChild(loading);

            try {
                const res = await fetch('/admin/media/json', {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) {
                    throw new Error(`HTTP ${res.status}`);
                }
                const data = await res.json();
                renderCards(data.items || []);
            } catch (_) {
                body.textContent = '';
                const err = document.createElement('p');
                err.className = 'admin-alert admin-alert-error';
                err.textContent = 'Could not load media uploads.';
                body.appendChild(err);
            }
        };

        if (closeBtn) {
            closeBtn.addEventListener('click', close);
        }
        backdrop.addEventListener('click', close);
        if (refreshBtn) {
            refreshBtn.addEventListener('click', loadMedia);
        }
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && panel.classList.contains('is-open')) {
                close();
            }
        });

        renderFeaturedSlot();

        return {
            open(openMode, insertCb) {
                lastFocused = document.activeElement;
                mode = openMode || 'insert';
                onInsertCallback = insertCb || null;
                renderFeaturedSlot();
                backdrop.hidden = false;
                panel.classList.add('is-open');
                panel.setAttribute('aria-hidden', 'false');
                if (closeBtn) {
                    closeBtn.focus();
                }
                loadMedia();
            },
        };
    }

    function initRichText(wrapper) {
        const textarea = wrapper.querySelector('textarea');
        const surface = wrapper.querySelector('.editor-surface');
        if (!textarea || !surface) {
            return;
        }

        surface.innerHTML = textarea.value;

        const sync = () => {
            textarea.value = surface.innerHTML;
        };

        surface.addEventListener('input', sync);
        surface.addEventListener('blur', sync);

        if (textarea.form) {
            textarea.form.addEventListener('submit', sync);
        }

        wrapper.querySelectorAll('[data-cmd]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const cmd = btn.getAttribute('data-cmd');
                const val = btn.getAttribute('data-val') || null;

                if (cmd === 'insertImage' && mediaDrawer) {
                    const savedSelection = saveSelection();
                    mediaDrawer.open('insert', (item, flags) => {
                        surface.focus();
                        restoreSelection(savedSelection);
                        const img = document.createElement('img');
                        img.src = item.relative_path;
                        img.alt = item.alt_text || '';
                        if (Array.isArray(flags) && flags.length > 0) {
                            img.className = flags.join(' ');
                        }
                        insertNodeAtCursor(surface, img);
                        sync();
                    });
                    return;
                }

                surface.focus();
                if (cmd === 'createLink') {
                    const url = window.prompt('Enter link URL (https:// or /):');
                    if (url && (url.startsWith('https://') || url.startsWith('http://') || url.startsWith('/'))) {
                        document.execCommand('createLink', false, url);
                    }
                } else if (cmd === 'insertImage') {
                    const url = window.prompt('Enter image URL (/uploads/... or https://):');
                    if (url && (url.startsWith('/uploads/') || url.startsWith('https://') || url.startsWith('http://'))) {
                        document.execCommand('insertImage', false, url);
                    }
                } else if (cmd) {
                    document.execCommand(cmd, false, val);
                }
                sync();
            });
        });
    }

    function saveSelection() {
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0) {
            return sel.getRangeAt(0).cloneRange();
        }
        return null;
    }

    function restoreSelection(range) {
        if (!range) {
            return;
        }
        const sel = window.getSelection();
        if (sel) {
            sel.removeAllRanges();
            sel.addRange(range);
        }
    }

    function insertNodeAtCursor(surface, node) {
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0) {
            const range = sel.getRangeAt(0);
            if (surface.contains(range.commonAncestorContainer)) {
                range.deleteContents();
                range.insertNode(node);
                range.setStartAfter(node);
                range.collapse(true);
                sel.removeAllRanges();
                sel.addRange(range);
                return;
            }
        }
        surface.appendChild(node);
    }

    function wrapSelection(textarea, before, after, placeholder) {
        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const selected = textarea.value.slice(start, end) || placeholder;
        const replacement = before + selected + after;
        textarea.value = textarea.value.slice(0, start) + replacement + textarea.value.slice(end);
        textarea.focus();
        textarea.setSelectionRange(start + before.length, start + before.length + selected.length);
    }

    function initMarkdown(wrapper) {
        const textarea = wrapper.querySelector('textarea');
        if (!textarea) {
            return;
        }

        wrapper.querySelectorAll('[data-md]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const action = btn.getAttribute('data-md');
                switch (action) {
                    case 'bold':
                        wrapSelection(textarea, '**', '**', 'bold text');
                        break;
                    case 'italic':
                        wrapSelection(textarea, '*', '*', 'italic text');
                        break;
                    case 'h2':
                        wrapSelection(textarea, '## ', '', 'Heading');
                        break;
                    case 'quote':
                        wrapSelection(textarea, '> ', '', 'Quote');
                        break;
                    case 'list':
                        wrapSelection(textarea, '- ', '', 'List item');
                        break;
                    case 'code':
                        wrapSelection(textarea, '`', '`', 'code');
                        break;
                    case 'link': {
                        const url = window.prompt('Enter link URL (https:// or /):');
                        if (url && (url.startsWith('https://') || url.startsWith('http://') || url.startsWith('/'))) {
                            wrapSelection(textarea, '[', `](${url})`, 'link text');
                        }
                        break;
                    }
                    case 'image': {
                        if (mediaDrawer) {
                            const start = textarea.selectionStart;
                            const end = textarea.selectionEnd;
                            mediaDrawer.open('insert', (item, flags) => {
                                const alt = (item.alt_text || 'image').replace(/[\[\]]/g, '');
                                const attr = Array.isArray(flags) && flags.length > 0
                                    ? '{' + flags.map((f) => '.' + f).join(' ') + '}'
                                    : '';
                                const md = `![${alt}](${item.relative_path})${attr}`;
                                textarea.value = textarea.value.slice(0, start) + md + textarea.value.slice(end);
                                textarea.focus();
                                const pos = start + md.length;
                                textarea.setSelectionRange(pos, pos);
                            });
                            break;
                        }
                        const url = window.prompt('Enter image URL (/uploads/... or https://):');
                        if (url && (url.startsWith('/uploads/') || url.startsWith('https://') || url.startsWith('http://'))) {
                            wrapSelection(textarea, '![', `](${url})`, 'alt text');
                        }
                        break;
                    }
                }
            });
        });
    }

    function initTagChips() {
        const input = document.querySelector('[data-tags-input]');
        const chips = document.querySelectorAll('[data-tag-chip]');
        if (!input || chips.length === 0) {
            return;
        }

        const parseTags = () =>
            input.value
                .split(',')
                .map((t) => t.trim())
                .filter((t) => t !== '');

        const syncChipStates = () => {
            const active = new Set(parseTags().map((t) => t.toLowerCase()));
            chips.forEach((chip) => {
                const name = (chip.getAttribute('data-tag-chip') || '').toLowerCase();
                chip.classList.toggle('is-selected', active.has(name));
            });
        };

        chips.forEach((chip) => {
            chip.addEventListener('click', () => {
                const tagName = (chip.getAttribute('data-tag-chip') || '').trim();
                if (!tagName) {
                    return;
                }

                const tags = parseTags();
                const lower = tagName.toLowerCase();
                const idx = tags.findIndex((t) => t.toLowerCase() === lower);

                if (idx >= 0) {
                    tags.splice(idx, 1);
                } else {
                    tags.push(tagName);
                }

                input.value = tags.join(', ');
                syncChipStates();
            });
        });

        input.addEventListener('input', syncChipStates);
        syncChipStates();
    }

    function initSettingsTabs() {
        const shell = document.querySelector('[data-settings-tabs]');
        if (!shell) {
            return;
        }

        const tabs = Array.from(shell.querySelectorAll('[data-tab-target]'));
        const panels = Array.from(shell.querySelectorAll('[data-tab-panel]'));
        const activeTabInput = shell.querySelector('[data-active-tab-input]');

        const activate = (target, focusTab = false) => {
            tabs.forEach((tab) => {
                const isMatch = tab.getAttribute('data-tab-target') === target;
                tab.classList.toggle('is-active', isMatch);
                tab.setAttribute('aria-selected', isMatch ? 'true' : 'false');
                tab.setAttribute('tabindex', isMatch ? '0' : '-1');
                if (isMatch && focusTab) {
                    tab.focus();
                }
            });

            panels.forEach((panel) => {
                const isMatch = panel.getAttribute('data-tab-panel') === target;
                panel.hidden = !isMatch;
            });

            if (activeTabInput && ['blog', 'profile', 'policies'].includes(target)) {
                activeTabInput.value = target;
            }

            try {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', target);
                window.history.replaceState(null, '', url.toString());
            } catch (_) {
                // Ignore history API errors
            }
        };

        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => {
                const target = tab.getAttribute('data-tab-target');
                if (target) {
                    activate(target);
                }
            });

            tab.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowRight') {
                    e.preventDefault();
                    const next = tabs[(index + 1) % tabs.length];
                    activate(next.getAttribute('data-tab-target'), true);
                } else if (e.key === 'ArrowLeft') {
                    e.preventDefault();
                    const prev = tabs[(index - 1 + tabs.length) % tabs.length];
                    activate(prev.getAttribute('data-tab-target'), true);
                }
            });
        });
    }

    function initSidebarCollapse() {
        const btn = document.querySelector('[data-sidebar-toggle]');
        if (!btn) {
            return;
        }

        const root = document.documentElement;
        const sync = () => {
            const collapsed = root.getAttribute('data-sidebar-collapsed') === 'true';
            btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            btn.setAttribute('title', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
        };

        btn.addEventListener('click', () => {
            const next = root.getAttribute('data-sidebar-collapsed') !== 'true';
            if (next) {
                root.setAttribute('data-sidebar-collapsed', 'true');
            } else {
                root.removeAttribute('data-sidebar-collapsed');
            }
            try {
                localStorage.setItem('nullblog_sidebar_collapsed', next ? '1' : '0');
            } catch (_) {
                // Ignore storage errors
            }
            sync();
        });

        sync();
    }

    function initConfirmActions() {
        document.addEventListener('click', (e) => {
            const target = e.target instanceof Element ? e.target.closest('[data-confirm]') : null;
            if (!target) {
                return;
            }
            const msg = target.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    }

    function initAutoSlug() {
        const titleInput = document.querySelector('input[name="title"][data-auto-slug]');
        const slugInput = document.querySelector('input[name="slug"]');
        if (!titleInput || !slugInput) {
            return;
        }

        let userEdited = slugInput.value.trim() !== '';
        slugInput.addEventListener('input', () => {
            userEdited = slugInput.value.trim() !== '';
        });

        titleInput.addEventListener('input', () => {
            if (userEdited) {
                return;
            }
            const slug = titleInput.value
                .toLowerCase()
                .trim()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '')
                .slice(0, 120);
            slugInput.value = slug;
        });
    }

    function initWordCounter() {
        const counter = document.querySelector('[data-word-counter]');
        const textarea = document.querySelector('textarea[name="content"]');
        if (!counter || !textarea) {
            return;
        }

        const surface = textarea.closest('.editor-wrap')?.querySelector('.editor-surface');
        const update = () => {
            const raw = surface ? (surface.textContent || '') : (textarea.value || '');
            const plain = raw.replace(/[`*_#>\[\]()~]+/g, ' ').trim();
            const words = plain === '' ? 0 : plain.split(/\s+/).length;
            const mins = Math.max(1, Math.ceil(words / 200));
            counter.textContent = `${words} word${words === 1 ? '' : 's'} · ${mins} min read`;
        };

        textarea.addEventListener('input', update);
        if (surface) {
            surface.addEventListener('input', update);
        }
        update();
    }

    function initSaveShortcut() {
        document.addEventListener('keydown', (e) => {
            if (!(e.metaKey || e.ctrlKey) || e.key.toLowerCase() !== 's') {
                return;
            }
            const form = document.querySelector('main form.admin-form[method="post"]');
            if (!form) {
                return;
            }
            e.preventDefault();
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });
    }

    function initPageOrderEditor() {
        const editor = document.querySelector('[data-page-order-editor]');
        if (!editor) {
            return;
        }

        const list = editor.querySelector('[data-page-order-list]');
        const parentSelect = document.querySelector('[data-page-parent-select]');
        const orderInput = document.querySelector('[data-page-order-input]');
        const treeInput = document.querySelector('[data-page-tree-input]');
        const titleInput = document.querySelector('form.admin-form input[name="title"]');
        const currentPageId = editor.getAttribute('data-current-page-id') || 'new';
        const MAX_DEPTH = 4;

        if (!list) {
            return;
        }

        const getItems = () => Array.from(list.querySelectorAll('.page-order-item'));

        const getDepth = (el) => Math.max(0, Math.min(MAX_DEPTH, parseInt(el.getAttribute('data-depth') || '0', 10) || 0));

        const setDepth = (el, depth) => {
            const clamped = Math.max(0, Math.min(MAX_DEPTH, depth));
            el.setAttribute('data-depth', String(clamped));
            el.style.setProperty('--depth', String(clamped));
        };

        const sync = () => {
            const items = getItems();
            const stack = [];
            const payload = [];

            items.forEach((item, index) => {
                const maxAllowed = index === 0 ? 0 : Math.min(MAX_DEPTH, getDepth(items[index - 1]) + 1);
                let depth = getDepth(item);
                if (depth > maxAllowed) {
                    depth = maxAllowed;
                }
                setDepth(item, depth);

                while (stack.length > depth) {
                    stack.pop();
                }

                const parentId = depth > 0 && stack[depth - 1] ? stack[depth - 1] : null;
                const itemId = item.getAttribute('data-page-id') || 'new';
                stack[depth] = itemId;

                const outdentBtn = item.querySelector('[data-page-outdent]');
                const indentBtn = item.querySelector('[data-page-indent]');
                if (outdentBtn) {
                    outdentBtn.disabled = depth <= 0;
                }
                if (indentBtn) {
                    indentBtn.disabled = index === 0 || depth >= maxAllowed;
                }

                payload.push({
                    id: itemId === 'new' ? 'new' : Number(itemId),
                    parent_id: parentId === null ? null : (parentId === 'new' ? 'new' : Number(parentId)),
                    nav_order: index + 1,
                });

                if (itemId === currentPageId) {
                    if (orderInput) {
                        orderInput.value = String(index + 1);
                    }
                    if (parentSelect) {
                        const targetVal = parentId && parentId !== 'new' ? String(parentId) : '';
                        if (parentSelect.value !== targetVal) {
                            const hasOption = Array.from(parentSelect.options).some((opt) => opt.value === targetVal);
                            if (hasOption) {
                                parentSelect.value = targetVal;
                            }
                        }
                    }
                }
            });

            if (treeInput) {
                treeInput.value = JSON.stringify(payload);
            }
        };

        let draggedEl = null;

        const clearDropMarks = () => {
            getItems().forEach((el) => {
                el.classList.remove('is-drop-before', 'is-drop-after');
            });
        };

        list.addEventListener('dragstart', (e) => {
            const item = e.target.closest('.page-order-item');
            if (!item) {
                return;
            }
            draggedEl = item;
            item.classList.add('is-dragging');
            if (e.dataTransfer) {
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', item.getAttribute('data-page-id') || '');
            }
        });

        list.addEventListener('dragend', () => {
            if (draggedEl) {
                draggedEl.classList.remove('is-dragging');
                draggedEl = null;
            }
            clearDropMarks();
            sync();
        });

        list.addEventListener('dragover', (e) => {
            if (!draggedEl) {
                return;
            }
            const target = e.target.closest('.page-order-item');
            if (!target || target === draggedEl) {
                return;
            }
            e.preventDefault();
            clearDropMarks();
            const rect = target.getBoundingClientRect();
            const after = (e.clientY - rect.top) > (rect.height / 2);
            target.classList.add(after ? 'is-drop-after' : 'is-drop-before');
        });

        list.addEventListener('drop', (e) => {
            if (!draggedEl) {
                return;
            }
            const target = e.target.closest('.page-order-item');
            if (!target || target === draggedEl) {
                return;
            }
            e.preventDefault();
            const rect = target.getBoundingClientRect();
            const after = (e.clientY - rect.top) > (rect.height / 2);
            if (after) {
                target.after(draggedEl);
            } else {
                target.before(draggedEl);
            }
            clearDropMarks();
            sync();
        });

        list.addEventListener('click', (e) => {
            const indentBtn = e.target.closest('[data-page-indent]');
            const outdentBtn = e.target.closest('[data-page-outdent]');
            const item = e.target.closest('.page-order-item');
            if (!item || (!indentBtn && !outdentBtn)) {
                return;
            }
            if (indentBtn) {
                setDepth(item, getDepth(item) + 1);
            } else if (outdentBtn) {
                setDepth(item, getDepth(item) - 1);
            }
            sync();
        });

        if (parentSelect) {
            parentSelect.addEventListener('change', () => {
                const currentEl = list.querySelector(`.page-order-item[data-page-id="${CSS.escape(currentPageId)}"]`);
                if (!currentEl) {
                    return;
                }
                const chosenParent = parentSelect.value;
                if (!chosenParent) {
                    setDepth(currentEl, 0);
                    list.appendChild(currentEl);
                } else {
                    const parentEl = list.querySelector(`.page-order-item[data-page-id="${CSS.escape(chosenParent)}"]`);
                    if (parentEl) {
                        const parentDepth = getDepth(parentEl);
                        parentEl.after(currentEl);
                        setDepth(currentEl, parentDepth + 1);
                    }
                }
                sync();
            });
        }

        if (titleInput) {
            const labelEl = list.querySelector('[data-current-page-label]');
            if (labelEl) {
                const syncCurrentTitle = () => {
                    const val = titleInput.value.trim();
                    labelEl.textContent = val !== '' ? val : 'Untitled Page (this page)';
                };
                syncCurrentTitle();
                titleInput.addEventListener('blur', syncCurrentTitle);
                titleInput.addEventListener('change', syncCurrentTitle);
            }
        }

        sync();
    }

    document.addEventListener('DOMContentLoaded', () => {
        mediaDrawer = createMediaDrawer();

        document.querySelectorAll('[data-open-media-picker]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (mediaDrawer) {
                    const pickerMode = btn.getAttribute('data-open-media-picker') || 'featured';
                    mediaDrawer.open(pickerMode, null);
                }
            });
        });

        document.querySelectorAll('[data-editor-mode="richtext"]').forEach(initRichText);
        document.querySelectorAll('[data-editor-mode="markdown"]').forEach(initMarkdown);
        initTagChips();
        initSettingsTabs();
        initSidebarCollapse();
        initConfirmActions();
        initAutoSlug();
        initWordCounter();
        initSaveShortcut();
        initPageOrderEditor();
    });
})();
