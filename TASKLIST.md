# nullBlog Task List

Living tracker of bugs, security hardening, performance improvements, and maintenance updates discovered via codebase scans. Items are grouped by priority and applied in incremental build updates, with completed work reflected in [CHANGELOG.md](CHANGELOG.md) and [README.md](README.md).

---

## Build Update 1 — Security & Access Control (Completed 2026-12-14)

- [x] **Prevent public access to draft posts** (`src/Controller/PostController.php`): Return `404` to unauthenticated visitors when `status !== 'published'`, while allowing authenticated admins to preview drafts.
- [x] **Close login username-enumeration timing side-channel** (`src/Core/Auth.php`): Run a dummy `password_verify()` when a username is not found so failed-login response times remain uniform.
- [x] **Fix `Security::safeRedirectPath()` port & query handling** (`src/Core/Security.php`): Compare host without port against `HTTP_HOST` and preserve safe query strings on same-origin redirects.
- [x] **Replace reflected `?plugin_error=` query parameter with session flash** (`src/Core/Session.php`, `src/Controller/AdminPluginController.php`, `src/Controller/AdminController.php`): Added `Session::flash()` / `Session::getFlash()` so plugin lifecycle errors are never reflected from URL query parameters.
- [x] **Fix `rel="noopener noreferrer"` stripping in `ContentRenderer::cleanAttributes()`** (`src/Core/ContentRenderer.php`): Enforce `rel="noopener noreferrer"` after attribute cleanup on external `<a>` tags.

## Build Update 2 — Bugs, Edge Cases & Performance (Completed 2026-12-14)

- [x] **Fix Markdown parser edge cases** (`src/Core/ContentRenderer.php`):
  - Added ordered list (`1. ...`) support (`<ol><li>...</li></ol>`).
  - Grouped consecutive blockquote lines (`> ...`) into a single `<blockquote>`.
  - Protected inline `` `code` `` spans, `<a>` tags, and `<img>` tags from bold (`**`) and italic (`*`) regex replacement.
- [x] **Preserve search/category/tag filters across pagination** (`src/Controller/PostController.php`, `src/View/posts/index.php`, `themes/default/views/posts/index.php`): Passed active query filters into pagination `baseUrl` and added contextual empty-state messaging for zero-match searches/filters.
- [x] **Preserve post `content_format` and validate foreign keys in Admin Post CRUD** (`src/Controller/AdminPostController.php`, `src/Core/Controller.php`):
  - Preserved each post's stored `content_format` when editing instead of overriding it with the global `editor_mode`.
  - Validated that submitted `category_id` and `featured_media_id` exist before saving (returning `422` instead of a PDO foreign-key `500`).
  - Switched title, subject, and tag length checks to `mb_strlen()` / `mb_substr()` for UTF-8 safety.
  - Added `Controller::notFoundAdmin()` so admin 404s render in `admin/layout`.
- [x] **Eliminate N+1 queries on post listings** (`src/Model/Post.php`, `src/Controller/AdminPostController.php`): Added `Post::attachRelationsBatch()` using batch `IN (...)` lookups for categories, featured media, authors, and tags.
- [x] **Enforce plugin `requires_php` and avoid redundant DB query on boot** (`src/Core/PluginManager.php`): Enforced `requires_php` checks in `install()`, `activate()`, and `bootActive()`, and read active plugin manifests directly on boot.

## Build Update 3 — Cleanup & Documentation (Completed 2026-12-14)

- [x] **Remove unused legacy views**: Deleted superseded `src/View/home/index.php`, `src/View/admin/themes.php`, and `src/View/admin/plugins.php`.
- [x] **Update stale Installer text & `.env.example`** (`src/Core/Installer.php`, `.env.example`): Updated schema migration summary list, sample post copy, and documented `MEDIA_MAX_BYTES` in `.env.example`.
- [x] **Sync `CHANGELOG.md` and `README.md`**: Documented all build updates, added missing `GET /admin/media/json` route, `src/View/auth/layout.php`, `TASKLIST.md`, and `MEDIA_MAX_BYTES` configuration.

## Build Update 4 — Responsive UI & Mobile Polish (Completed 2026-12-14)

- [x] **Fix Author Card / About Admin avatar on mobile** (`src/View/partials/ui/author-card.php`, `public/themes/default/style.css`, `public/themes/retro/style.css`): Added `.author-avatar-wrap` (`flex: 0 0 68px`, `overflow: hidden`, `padding: 0`, `border-radius: 4px`) and `.author-info` (`min-width: 0; flex: 1`) so the avatar is never collapsed or clipped on narrow mobile screens, using a responsive 40% avatar / 60% name-and-info row layout at `<= 560px`.
- [x] **Fix Admin Profile avatar preview & mobile admin layout** (`src/View/admin/settings.php`, `src/View/admin/posts/index.php`, `public/assets/css/admin.css`): Added `.admin-avatar-preview` / `.admin-avatar-img` (`flex: 0 0 64px; aspect-ratio: 1 / 1`), fixed collapsed sidebar overriding full-width mobile layout (`<= 700px`), wrapped admin post tables in `.admin-table-wrap` for horizontal scrolling, made `.admin-tabs` horizontally scrollable on narrow screens, and sized `.offcanvas-panel` to `100vw` on mobile.
- [x] **Improve frontend mobile usability** (`public/themes/default/style.css`, `public/themes/retro/style.css`): Added horizontal scrolling for wide tables inside `.post-body`, stacked `.search-form` cleanly with a full-width submit button at `<= 480px`, and made `.pagination` wrap with touch-friendly button heights.

## Build Update 5 — `APP_KEY` Boot Enforcement & OWASP Admin Password Setup (Completed 2026-12-14)

- [x] **Require 256-bit `APP_KEY` in `.env` on app boot** (`src/Core/AppKey.php`, `src/Config/bootstrap.php`, `src/View/errors/app-key.php`, `bin/app-key.php`): Added `AppKey::generate()`, `AppKey::raw()`, `AppKey::require()`, `AppKey::upsertEnvKey()`, CLI generator (`php bin/app-key.php --write`), and HTTP boot enforcement returning `503` with setup instructions if `APP_KEY` is missing or weak.
- [x] **Add OWASP password validator & `APP_KEY`-peppered Argon2id hashing** (`src/Core/Password.php`): Enforces 12–128 chars, >= 3 character classes, no 4+ repeated chars, no username/email substring, and common-password rejection; hashes with HMAC-SHA256 (`APP_KEY` pepper) + `PASSWORD_ARGON2ID` (64 MiB memory, 3 iterations).
- [x] **Add Create Admin Password & Change Admin Password flows** (`src/Core/Auth.php`, `src/Controller/AuthController.php`, `src/View/admin/setup-password.php`, `src/View/admin/login.php`, `src/Controller/AdminController.php`, `src/View/admin/settings.php`, `src/Core/Installer.php`, `src/Config/routes.php`):
  - Redirects unconfigured admins to `GET/POST /admin/setup-password` (locked with `403` once configured).
  - Transparently upgrades legacy un-peppered hashes in DB on successful login.
  - Added authenticated password rotation (`POST /admin/settings/password`) in Admin Profile settings.

## Build Update 6 — Sharp-Cornered Admin UI & SVG Icon Buttons (Completed 2026-12-14)

- [x] **Remove Bootstrap-style rounded corners in Admin UI** (`public/assets/css/admin.css`, `src/View/admin/settings.php`, `src/View/admin/media.php`, `src/View/admin/setup-password.php`, `src/View/errors/app-key.php`): Standardized `--admin-radius: 0px` across cards, buttons, inputs, tables, alerts, badges, tabs, tag chips, sidebar nav items, and offcanvas media cards, with crisp left-accent borders on active nav items and alerts and sharp bottom-accent underlines on active tabs.
- [x] **Replace text-heavy action buttons with compact SVG icon buttons** (`src/View/admin/posts/index.php`, `src/View/admin/posts/form.php`, `src/View/admin/media.php`, `src/View/admin/settings.php`, `src/View/admin/dashboard.php`): Added `.admin-icon`, `.admin-btn-icon`, and `.admin-btn-group` with accessible `title` + `aria-label` attributes across post row edit/delete actions, editor formatting toolbars, offcanvas media controls, media card deletes, category save/delete actions, plugin install/activate/deactivate/uninstall actions, and dashboard quick actions.
- [x] **Shift light and dark palettes to slate / dark-grey / off-white** (`public/assets/css/admin.css`, `public/themes/default/style.css`): Replaced blue accents and navy-tinted dark surfaces with neutral off-white (`#f4f4f3` / `#f7f7f5`), matte charcoal/dark-grey (`#141517` / `#131416`), and slate accents (`#373a40` light, `#c8cbd0` dark) with high-contrast `--admin-accent-text`.
- [x] **Single-post footer timestamp, SVG Copy Link & 6-color rotations** (`themes/default/views/posts/show.php`, `public/themes/default/style.css`, `public/assets/js/app.js`): Moved single-post `Published` timestamp to bottom-right of `.post-feature-card` in bold muted text alongside an SVG-only Copy Link button, and applied the 6-color tag rotation to `.site-nav-list` links and `.post-body` headings (`h2`–`h4`).

## Build Update 7 — Admin Pagination, Rate-Limit Cleanup, Feeds & Automated Tests (Completed 2026-12-14)

- [x] **Add pagination to Admin Posts (`/admin/posts`) and Admin Media (`/admin/media`)** (`src/Controller/AdminPostController.php`, `src/Controller/MediaController.php`, `src/View/admin/posts/index.php`, `src/View/admin/media.php`, `public/assets/css/admin.css`): Paginates posts (25/page) and media (24/page) with Prev/Next controls and total counts.
- [x] **Add periodic cleanup for expired login rate-limit files** (`src/Core/Auth.php`): Added `Auth::pruneRateLimits()` with opportunistic cleanup during failed logins to remove expired lockouts and stale/corrupted files in `storage/rate_limits/`.
- [x] **Add RSS 2.0 feed (`/feed.xml`) and XML sitemap (`/sitemap.xml`)** (`src/Controller/FeedController.php`, `src/Config/routes.php`, `themes/default/views/layouts/main.php`, `src/View/layouts/main.php`): Serves latest 20 published posts as RSS 2.0, public pages + published posts as `sitemap.xml`, and adds RSS `<link rel="alternate">` autodiscovery.
- [x] **Add zero-dependency automated CLI test suite** (`bin/test.php`): Covers `AppKey`, `Password` (OWASP policy + `APP_KEY` pepper binding), `Security::safeRedirectPath()`, `ContentRenderer` (Markdown & XSS sanitization), `Router`, `Hooks`, `Auth::pruneRateLimits()`, and `Post::formatTimestamp()`.

## Build Update 8 — Single-Post SVG Social Share Links (Completed 2026-12-14)

- [x] **Expand single-post `.post-share-actions` row with SVG-only social media share links** (`themes/default/views/posts/show.php`, `public/themes/default/style.css`): Added privacy-respecting static share links for Bluesky, X, and Email alongside the Copy Link button (zero third-party scripts, CSP-safe, accessible `aria-label` + `title`).

## Build Update 9 — Admin Post Filters, Reading Time & `robots.txt` (Completed 2026-12-14)

- [x] **Add admin search and status filter to `/admin/posts`** (`src/Model/Post.php`, `src/Controller/AdminPostController.php`, `src/View/admin/posts/index.php`, `public/assets/css/admin.css`): Added `Post::paginateAdmin()` with search (`title`/`subject`/`slug`) and status (`published`/`draft`) filters preserved across pagination, plus a compact sharp-cornered filter bar.
- [x] **Add estimated reading time on single posts** (`src/Model/Post.php`, `themes/default/views/posts/show.php`, `src/View/posts/show.php`): Added `Post::readingTimeMinutes()` (200 WPM, minimum 1 min), attached `reading_time_minutes` during hydration, and displayed `X min read` in `.post-meta`.
- [x] **Add `GET /robots.txt` referencing `/sitemap.xml`** (`src/Controller/FeedController.php`, `src/Config/routes.php`): Disallows `/admin/` and `/install` and advertises the dynamic `Sitemap:` URL.

## Build Update 10 — Admin Safety & Editorial UX (Completed 2026-12-14)

- [x] **Add CSP-safe confirmation prompts on destructive Admin actions** (`public/assets/js/admin.js`, `src/View/admin/posts/index.php`, `src/View/admin/media.php`, `src/View/admin/settings.php`): Added `data-confirm` confirmation prompts on post delete, media delete, category delete, and plugin uninstall buttons.
- [x] **Add live word count / reading time and auto-slug generation in Post Editor** (`public/assets/js/admin.js`, `src/View/admin/posts/form.php`): Live word count and estimated reading time under the editor, plus automatic slug generation from title on new posts until manually edited.
- [x] **Add View/Preview button on Admin Posts and Draft Preview banner on single posts** (`src/View/admin/posts/index.php`, `src/Controller/PostController.php`, `themes/default/views/posts/show.php`, `src/View/posts/show.php`): Added an eye SVG quick-view/preview button per post row and a clear Draft Preview warning banner when an admin previews an unpublished draft.
- [x] **Add Previous / Next published post navigation** (`src/Model/Post.php`, `src/Controller/PostController.php`, `themes/default/views/posts/show.php`, `src/View/posts/show.php`, `public/themes/default/style.css`): Added `Post::adjacentPublished()` and clean `.post-adjacent-nav` links at the bottom of single posts.

## Build Update 11 — SEO Canonical/OG Polish, Dashboard Stats, Media Alt-Text & Code Copy (Completed 2026-12-14)

- [x] **Add `<link rel="canonical">` and absolute `og:image` URLs** (`themes/default/views/layouts/main.php`, `src/View/layouts/main.php`, `plugins/seo-audit/src/SeoAuditPlugin.php`): Emits canonical URLs on all frontend pages and resolves `og:image` to full absolute URLs for social link previews.
- [x] **Expand Admin Dashboard stats** (`src/Controller/AdminController.php`, `src/View/admin/dashboard.php`): Displays published vs. draft post counts, category count, media count, and active editor mode at a glance.
- [x] **Add inline Media Library alt-text editing** (`src/Controller/MediaController.php`, `src/Config/routes.php`, `src/View/admin/media.php`): Added `POST /admin/media/{id}` with inline alt-text input and Save SVG icon button on each media card.
- [x] **Add SVG Copy button to post code blocks** (`public/assets/js/app.js`, `public/themes/default/style.css`): CSP-safe SVG copy button on `.post-body pre` blocks with 2-second copied checkmark feedback.

## Build Update 12 — Pinned / Sticky Posts (Completed 2026-12-14)

- [x] **Add `posts.is_pinned` schema column & migration** (`src/Config/Schema.php`, `src/Model/Post.php`): Added `is_pinned TINYINT(1) NOT NULL DEFAULT 0` with `idx_posts_pinned_status` index and safe `ALTER TABLE` upgrade, and prioritized `is_pinned DESC` ordering in `Post::paginatePublished()` and `Post::paginateAdmin()`.
- [x] **Add Admin Pin controls** (`src/Controller/AdminPostController.php`, `src/Config/routes.php`, `src/View/admin/posts/form.php`, `src/View/admin/posts/index.php`): Added "Pin post to top of blog" checkbox in the post editor, one-click Pin/Unpin SVG toggle (`POST /admin/posts/{id}/pin`), and `Pinned` badge in `/admin/posts`.
- [x] **Style pinned post cards on frontend themes** (`themes/default/views/partials/ui/post-card.php`, `src/View/partials/ui/post-card.php`, `public/themes/default/style.css`, `public/themes/retro/style.css`): Added `.post-card.is-pinned` accent-bordered treatment with a subtle SVG pin icon + `Pinned` label at the top of pinned cards.

## Build Update 13 — Markdown Tables, Active Filter Chips & Tag Pruning (Completed 2026-12-14)

- [x] **Add GFM Markdown table & Rich-Text HTML table support** (`src/Core/ContentRenderer.php`, `bin/test.php`): Added GFM pipe-table parsing (emitting semantic `<table><thead><tr><th scope="col">...` markup) and allowlisted `table`/`thead`/`tbody`/`tr`/`th`/`td` in `ContentRenderer::sanitizeHtml()`.
- [x] **Add active filter chips to `/posts`** (`themes/default/views/posts/index.php`, `src/View/posts/index.php`): Displays active search, category, and tag filter badges with a one-click `Clear` button.
- [x] **Add unused tag pruning in Admin Settings** (`src/Model/Tag.php`, `src/Controller/AdminController.php`, `src/Config/routes.php`, `src/View/admin/settings.php`): Added `Tag::pruneUnused()` and `POST /admin/settings/tags/prune` with confirmation prompt inside the Categories tab.

## Build Update 14 — JSON Feed 1.1, Keyboard Save Shortcut & Scroll-to-Top (Completed 2026-12-14)

- [x] **Add JSON Feed 1.1 endpoint (`GET /feed.json`) and autodiscovery** (`src/Controller/FeedController.php`, `src/Config/routes.php`, `themes/default/views/layouts/main.php`, `src/View/layouts/main.php`): Serves the latest 20 published posts as `application/feed+json` with rendered HTML, summary, tags, author, featured image, and ISO 8601 dates.
- [x] **Add `Cmd/Ctrl + S` keyboard save shortcut in Admin** (`public/assets/js/admin.js`): Submits the active admin post/settings form cleanly via `requestSubmit()` (syncing Rich Text editors automatically).
- [x] **Add SVG Scroll-to-Top button on frontend** (`public/assets/js/app.js`, `public/themes/default/style.css`): CSP-safe SVG up-arrow button appearing after scrolling `> 360px` with `prefers-reduced-motion` support.

---

## Backlog / Future Builds

*All tracked tasks completed! Add new items here as they arise.*
