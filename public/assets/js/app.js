(() => {
    // 1. Light / Dark Color Mode & Theme Switcher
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

    // 2. Fluid Viewport Media Lightbox Modal
    function createModal() {
        const dialog = document.createElement('dialog');
        dialog.className = 'media-modal';
        dialog.setAttribute('aria-label', 'Image preview');

        const figure = document.createElement('figure');
        figure.className = 'media-modal-inner';

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'media-modal-close';
        closeBtn.setAttribute('aria-label', 'Close image preview');
        closeBtn.textContent = 'Close';

        const img = document.createElement('img');
        img.className = 'media-modal-img';
        img.alt = '';

        const caption = document.createElement('figcaption');
        caption.className = 'media-modal-caption';

        figure.appendChild(closeBtn);
        figure.appendChild(img);
        figure.appendChild(caption);
        dialog.appendChild(figure);
        document.body.appendChild(dialog);

        const close = () => {
            if (dialog.open) {
                dialog.close();
            }
        };

        closeBtn.addEventListener('click', close);
        dialog.addEventListener('click', (e) => {
            if (e.target === dialog) {
                close();
            }
        });

        return {
            open(src, alt) {
                img.src = src;
                img.alt = alt || '';
                caption.textContent = alt || '';
                caption.hidden = !alt;
                if (!dialog.open) {
                    dialog.showModal();
                }
            },
        };
    }

    function initMediaModal() {
        const triggers = document.querySelectorAll('[data-lightbox-src], .post-body img');
        if (triggers.length === 0) {
            return;
        }

        const modal = createModal();

        triggers.forEach((el) => {
            if (el.tagName === 'IMG' && !el.hasAttribute('data-lightbox-src')) {
                el.classList.add('post-media-expandable');
                el.setAttribute('tabindex', '0');
                el.setAttribute('role', 'button');
                el.setAttribute('aria-label', 'Expand image: ' + (el.getAttribute('alt') || 'post image'));
                const openInline = () => {
                    const src = el.getAttribute('src') || '';
                    if (src) {
                        modal.open(src, el.getAttribute('alt') || '');
                    }
                };
                el.addEventListener('click', openInline);
                el.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        openInline();
                    }
                });
                return;
            }

            el.addEventListener('click', () => {
                const src = el.getAttribute('data-lightbox-src') || '';
                const alt = el.getAttribute('data-lightbox-alt') || '';
                if (src) {
                    modal.open(src, alt);
                }
            });
        });
    }

    function initMobileNav() {
        const toggle = document.querySelector('[data-nav-toggle]');
        const menu = document.querySelector('[data-nav-menu]');
        if (!toggle || !menu) {
            return;
        }

        const setOpen = (open) => {
            menu.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Close navigation menu' : 'Open navigation menu');
        };

        toggle.addEventListener('click', () => {
            setOpen(!menu.classList.contains('is-open'));
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && menu.classList.contains('is-open')) {
                setOpen(false);
                toggle.focus();
            }
        });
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

        initMobileNav();
        initMediaModal();
    });
})();
