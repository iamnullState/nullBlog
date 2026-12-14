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
        closeBtn.setAttribute('title', 'Close');

        const svgNS = 'http://www.w3.org/2000/svg';
        const closeSvg = document.createElementNS(svgNS, 'svg');
        closeSvg.setAttribute('viewBox', '0 0 24 24');
        closeSvg.setAttribute('aria-hidden', 'true');
        closeSvg.classList.add('media-modal-close-icon');
        [
            { x1: '18', y1: '6', x2: '6', y2: '18' },
            { x1: '6', y1: '6', x2: '18', y2: '18' },
        ].forEach((coords) => {
            const line = document.createElementNS(svgNS, 'line');
            Object.entries(coords).forEach(([k, v]) => line.setAttribute(k, v));
            closeSvg.appendChild(line);
        });
        closeBtn.appendChild(closeSvg);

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

    function initCopyLink() {
        document.querySelectorAll('[data-copy-link]').forEach((btn) => {
            let resetTimer = null;

            const markCopied = () => {
                btn.classList.add('is-copied');
                btn.setAttribute('title', 'Copied!');
                btn.setAttribute('aria-label', 'Link copied');
                if (resetTimer) {
                    clearTimeout(resetTimer);
                }
                resetTimer = setTimeout(() => {
                    btn.classList.remove('is-copied');
                    btn.setAttribute('title', 'Copy link');
                    btn.setAttribute('aria-label', 'Copy link to post');
                }, 2000);
            };

            btn.addEventListener('click', () => {
                const url = btn.getAttribute('data-copy-url') || window.location.href;
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(url).then(markCopied).catch(() => {});
                    return;
                }

                const tmp = document.createElement('textarea');
                tmp.value = url;
                tmp.setAttribute('readonly', '');
                tmp.style.position = 'fixed';
                tmp.style.opacity = '0';
                document.body.appendChild(tmp);
                tmp.select();
                try {
                    document.execCommand('copy');
                    markCopied();
                } catch (_) {
                    // Ignore copy failures
                }
                document.body.removeChild(tmp);
            });
        });
    }

    function initExpandTags() {
        document.querySelectorAll('[data-expand-tags]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const nav = btn.closest('.post-tags');
                if (nav) {
                    nav.classList.add('is-expanded');
                }
            });
        });
    }

    function initCodeCopy() {
        const blocks = document.querySelectorAll('.post-body pre');
        if (blocks.length === 0) {
            return;
        }

        const svgNS = 'http://www.w3.org/2000/svg';
        const makeSvg = (paths) => {
            const svg = document.createElementNS(svgNS, 'svg');
            svg.setAttribute('viewBox', '0 0 24 24');
            svg.setAttribute('aria-hidden', 'true');
            svg.classList.add('code-copy-icon');
            paths.forEach(([tag, attrs]) => {
                const el = document.createElementNS(svgNS, tag);
                Object.entries(attrs).forEach(([k, v]) => el.setAttribute(k, v));
                svg.appendChild(el);
            });
            return svg;
        };

        blocks.forEach((pre) => {
            const code = pre.querySelector('code') || pre;
            pre.classList.add('has-code-copy');

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'code-copy-btn';
            btn.setAttribute('aria-label', 'Copy code');
            btn.setAttribute('title', 'Copy code');

            const copyIcon = makeSvg([
                ['rect', { x: '9', y: '9', width: '13', height: '13' }],
                ['path', { d: 'M5 15H4V4h11v1' }],
            ]);
            copyIcon.classList.add('icon-copy');

            const checkIcon = makeSvg([
                ['polyline', { points: '20 6 9 17 4 12' }],
            ]);
            checkIcon.classList.add('icon-check');

            btn.appendChild(copyIcon);
            btn.appendChild(checkIcon);
            pre.appendChild(btn);

            let timer = null;
            const markCopied = () => {
                btn.classList.add('is-copied');
                btn.setAttribute('title', 'Copied!');
                btn.setAttribute('aria-label', 'Code copied');
                if (timer) {
                    clearTimeout(timer);
                }
                timer = setTimeout(() => {
                    btn.classList.remove('is-copied');
                    btn.setAttribute('title', 'Copy code');
                    btn.setAttribute('aria-label', 'Copy code');
                }, 2000);
            };

            btn.addEventListener('click', () => {
                const text = code.textContent || '';
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(markCopied).catch(() => {});
                }
            });
        });
    }

    function initScrollToTop() {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'scroll-top-btn';
        btn.setAttribute('aria-label', 'Scroll to top');
        btn.setAttribute('title', 'Back to top');

        const svgNS = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(svgNS, 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('aria-hidden', 'true');
        svg.classList.add('scroll-top-icon');

        const line = document.createElementNS(svgNS, 'line');
        line.setAttribute('x1', '12');
        line.setAttribute('y1', '19');
        line.setAttribute('x2', '12');
        line.setAttribute('y2', '5');
        svg.appendChild(line);

        const poly = document.createElementNS(svgNS, 'polyline');
        poly.setAttribute('points', '5 12 12 5 19 12');
        svg.appendChild(poly);

        btn.appendChild(svg);
        document.body.appendChild(btn);

        const sync = () => {
            btn.classList.toggle('is-visible', window.scrollY > 360);
        };

        window.addEventListener('scroll', sync, { passive: true });
        btn.addEventListener('click', () => {
            const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            window.scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' });
        });
        sync();
    }

    // 7. Collapsible Parent / Child Sidebar Submenus
    function initNavSubmenus() {
        const groups = Array.from(document.querySelectorAll('[data-nav-group]'));
        if (groups.length === 0) {
            return;
        }

        const mobileMq = window.matchMedia ? window.matchMedia('(max-width: 768px)') : null;

        const syncDefaults = () => {
            const isMobile = mobileMq ? mobileMq.matches : window.innerWidth <= 768;
            groups.forEach((group) => {
                const btn = group.querySelector(':scope > .site-nav-row > [data-nav-subtoggle]');
                if (!btn) {
                    return;
                }
                if (group.hasAttribute('data-nav-user-toggled')) {
                    return;
                }
                const hasActive = group.classList.contains('has-active-child');
                if (isMobile) {
                    const open = hasActive;
                    group.classList.toggle('is-expanded', open);
                    group.classList.remove('is-collapsed');
                    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                } else {
                    group.classList.remove('is-collapsed');
                    group.classList.add('is-expanded');
                    btn.setAttribute('aria-expanded', 'true');
                }
            });
        };

        groups.forEach((group) => {
            const btn = group.querySelector(':scope > .site-nav-row > [data-nav-subtoggle]');
            if (!btn) {
                return;
            }
            btn.addEventListener('click', () => {
                const isMobile = mobileMq ? mobileMq.matches : window.innerWidth <= 768;
                group.setAttribute('data-nav-user-toggled', '1');
                if (isMobile) {
                    const nextOpen = !group.classList.contains('is-expanded');
                    group.classList.toggle('is-expanded', nextOpen);
                    group.classList.toggle('is-collapsed', !nextOpen);
                    btn.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
                } else {
                    const nextCollapsed = !group.classList.contains('is-collapsed');
                    group.classList.toggle('is-collapsed', nextCollapsed);
                    group.classList.toggle('is-expanded', !nextCollapsed);
                    btn.setAttribute('aria-expanded', nextCollapsed ? 'false' : 'true');
                }
            });
        });

        if (mobileMq && typeof mobileMq.addEventListener === 'function') {
            mobileMq.addEventListener('change', syncDefaults);
        }
        syncDefaults();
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
        initNavSubmenus();
        initMediaModal();
        initCopyLink();
        initExpandTags();
        initCodeCopy();
        initScrollToTop();
    });
})();
