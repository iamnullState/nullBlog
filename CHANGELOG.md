# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased] - 2026-12-13

### Added
- MVC foundation with PSR-4 `App\` autoloading, `.env` loading, and error configuration in `src/Config/bootstrap.php`.
- Environment templates and ignore rules (`.env.example`, `.env`, `.gitignore`).
- Lazy PDO database manager in `src/Config/Database.php` and `App\Model\Post` model.
- Page router (`src/Core/Router.php`) with dynamic route parameters, 404 handling, and route table (`src/Config/routes.php`) wired through `public/index.php`.
- View templating engine (`src/Core/View.php`) and base controller (`src/Core/Controller.php`) with layout buffering, partials, and HTML escaping.
- Frontend theme and template override system (`src/Core/Theme.php`) with `default` and `retro` themes (`themes/default/`, `themes/retro/`, `public/themes/`).
- Visitor frontend theme switcher (`POST /theme` via `src/Controller/ThemeController.php`).
- Static admin UI (`src/Controller/AdminController.php`, `src/View/admin/`, `public/assets/css/admin.css`) with dashboard and site-wide theme manager (`/admin`, `/admin/themes`).
- Light and dark mode support across frontend themes and static admin UI (`public/assets/js/color-mode.js` and CSS custom properties).
- OWASP security baseline: `Security`, `Session`, and `Auth` core classes (`src/Core/Security.php`, `src/Core/Session.php`, `src/Core/Auth.php`).
- Admin authentication and login lockout (`src/Controller/AuthController.php`, `src/View/admin/login.php`), session idle timeout, regeneration on login, and logout destruction.
- Automatic CSRF token enforcement on all `POST` routes and HTTP method allowlisting (`GET`, `HEAD`, `POST`) in `src/Core/Router.php`.
- Nonce-based CSP and OWASP security headers, admin `no-store` cache headers, path-traversal guards in `View` and `Theme`, slug validation, open-redirect protection, and production error logging (`src/View/errors/403.php`, `src/View/errors/500.php`).
- Standard reusable blog UI partials in `src/View/partials/ui/` (`alert`, `badge`, `breadcrumbs`, `empty-state`, `pagination`, `post-card`, `search-form`, `sidebar`).
- Full component stylesheets for buttons, forms, cards, badges, alerts, tables, breadcrumbs, pagination, empty states, and sidebars in `default`, `retro`, and static `admin.css` (light and dark modes).
- OWASP-compliant PDO ORM base (`src/Core/Model.php`) with strict SQL identifier validation, `$fillable` mass-assignment allowlists, parameterized queries, and pagination; added `User`, `Setting`, and refactored `Post` models (`src/Model/`).
- First-time install wizard (`src/Core/Installer.php`, `src/Controller/InstallController.php`, `src/View/install/`, `/install`) for PDO database creation, schema migration (`users`, `posts`, `settings`), admin/post seeding, `.env` generation (`0600`), and lockfile protection (`storage/installed.lock`).
- Database-backed admin authentication in `src/Core/Auth.php` with `.env` fallback, and ORM-powered search/pagination in `src/Controller/PostController.php`.
- Unified schema migrator (`src/Config/Schema.php`) and CLI script (`bin/migrate.php`) creating/upgrading `categories`, `tags`, `post_tags`, and `posts` (`subject`, `sub_content`, `content`, `category_id`, 24-hour `DATETIME` timestamps).
- `Category` and `Tag` ORM models (`src/Model/Category.php`, `src/Model/Tag.php`), expanded `Post` ORM with category/tag/author relations, `?category=`/`?tag=` filtering, and 24-hour (`Y-m-d H:i:s`) timestamp formatting.
- Media schema (`media`, `post_media`, `posts.featured_media_id`), `Media` ORM model (`src/Model/Media.php`), and OWASP-hardened `MediaUploader` (`src/Core/MediaUploader.php`) that validates real MIME/dimensions, strips all EXIF/GPS/user metadata, converts to WebP, and randomizes filenames.
- Static Admin Media Library (`/admin/media`, `src/Controller/MediaController.php`, `src/View/admin/media.php`) and featured image rendering in post views.
- Admin post management CRUD (`/admin/posts`, `src/Controller/AdminPostController.php`, `src/View/admin/posts/`) with title, subject, slug, category, featured media, comma-separated tags, status, sub-content, and content.
- Admin Settings / Preferences menu (`/admin/settings`, `src/View/admin/settings.php`) allowing admins to toggle between Markdown and Rich Text editing (`editor_mode` stored in `settings`).
- Local CSP-safe editor toolbar (`public/assets/js/admin-editor.js`), `posts.content_format` schema column, and OWASP XSS-safe `ContentRenderer` (`src/Core/ContentRenderer.php`) supporting both Markdown rendering and DOMDocument HTML allowlist sanitization.
- Expanded Admin Settings (`/admin/settings`) with blog name (`.site-brand`), blog tagline, admin avatar upload (using `MediaUploader` WebP + metadata stripping), read-only display username, quick About Me bio, and social media links (GitHub, Bluesky, X, Email, CodePen, Personal Website).
- Cached `Setting::site()` helper (`src/Model/Setting.php`) and frontend `author-card` partial (`src/View/partials/ui/author-card.php`) rendered on Home and About pages.
- Categories CRUD section inside Admin Settings (`/admin/settings#categories`, `POST /admin/settings/categories`, `/{id}`, `/{id}/delete`) with name/slug uniqueness validation and CSRF protection.
- Commonly used tags selector (`Tag::mostUsed()`) on Admin post create/edit forms with one-click toggle chips in `public/assets/js/admin-editor.js`.
- Float-right post featured image thumbnails (`post-card.php`, `posts/show.php`) with viewport-constrained fluid modal lightbox (`public/assets/js/media-modal.js`) for featured and inline post images.
- Right offcanvas Media Library picker on Admin post create/edit forms (`GET /admin/media/json`, newest first) with a top Featured Photo section separated by `<hr>` from the media card listing for featured selection and editor insertion (Markdown and Rich Text).
- Semantic HTML5 and WCAG accessibility sweep across all frontend, theme, admin, and install views: skip-to-content links, `:focus-visible` outlines, `aria-current="page"`, landmark labels, `<section>`/`<article>`/`<figure>`/`<figcaption>`/`<header>`/`<footer>`/`<time>`, table captions and `scope="col"`, `role="toolbar"`, `aria-live`, keyboard-accessible inline image expansion, and offcanvas dialog focus management.
- Consolidated JS into single per-surface bundles: `public/assets/js/app.js` (frontend/install) and `public/assets/js/admin.js` (admin).
- Configurable image insert flags in the offcanvas Media Picker (`img-fluid`, `size-small`/`size-normal`/`size-large`/`size-full`, `align-left`/`align-center`/`align-right`, `float-none`/`float-left`/`float-right`) supported in both Markdown (`{.flag}`) and Rich Text (`class="..."`) with strict OWASP class allowlisting in `ContentRenderer`.
- Tabbed Admin Settings UI (`Blog` including Frontend Theme selection, `Admin Profile` including Social Media, `Categories`) with ARIA `tablist`/`tab`/`tabpanel` semantics, keyboard Left/Right navigation, and `?tab=` persistence across form submissions.
- Configurable default home route (`/`) in Blog Settings: toggle between the manually editable static landing page (`src/View/home/landing.php`) and the blog post listings (`PostController::index()`).
- Policies tab in Admin Settings (`/admin/settings?tab=policies`) and public `/policies` page (`src/View/home/policies.php`) for Data Policy, Terms of Use, and Contact for Queries, with automatic 24-hour `Posted` and `Last Revised` timestamps.
- Directory-discovered Plugin System: `plugins` DB table (`src/Config/Schema.php`), `Plugin` model (`src/Model/Plugin.php`), `Hooks`, `PluginInterface`, `PluginManager` (`src/Core/`), `View::renderPlugin()`, Plugins tab in Admin Settings (`/admin/settings?tab=plugins`, `AdminPluginController`), and reference `plugins/seo-audit/` plugin.
- Added `PLUGIN.md` developer guide covering plugin directory layout, `plugin.json` manifest, `PluginInterface` lifecycle, PDO/ORM tables, routing, `View::renderPlugin()`, core hooks, and security requirements.
- Added tabbed Plugin Settings convention (`[data-settings-tabs]`, `plg_<slug>_*` settings) on each plugin's own admin page, implemented in `plugins/seo-audit` (`/admin/seo-audit?tab=settings`) and documented in `PLUGIN.md`.
- Updated Admin sidebar with collapsible toggle (`224px` expanded with icons + text, `56px` / 25% collapsed with `1em` SVG icons only, persisted in `localStorage`), pinned Settings as second-to-last and Logout as last link, and moved the Admin color mode toggle into Blog Settings (`/admin/settings?tab=blog`).
- Added `admin.dashboard.widgets` plugin filter hook and **Display widget on Admin Dashboard** setting in `plugins/seo-audit` (documented in `PLUGIN.md`).
- Removed theme switcher, theme name labels, and color mode toggle controls from public frontend headers and footers (`src/View/partials/header.php`, `src/View/partials/footer.php`, `themes/retro/views/layouts/main.php`).
- Added standalone `src/View/auth/layout.php` so authentication and unauthenticated `/admin/*` views render without the admin sidebar or topbar.
- Wired plugin hooks across post content (`post.content.raw`, `post.content.render`), single post views (`post.show.meta`, `post.show.before_content`, `post.show.after_content`), post listings/cards (`posts.index.before`, `posts.index.after`, `post.card.meta`, `post.card.footer`), layouts (`frontend.head` with page/post context, `frontend.footer`, `frontend.footer.links`), and admin post forms/lifecycle (`admin.post.form.fields`, `post.deleted`); updated `seo-audit` to emit single-post SEO/Open Graph meta tags and documented all hooks in `PLUGIN.md`.
- Updated `default` theme (`themes/default/views/layouts/main.php`, `public/themes/default/style.css`) to a 2-column flex container (20% left menu, 80% content) with a collapsible mobile hamburger menu (`public/assets/js/app.js`).
- Styled `default` theme single post featured header card with dot-grid cover photo background, borderless sub-content quote, display headline, author card below post, `100dvh` sticky footer, sticky blurred mobile navbar, alternating rainbow badges/tags, accent-bordered buttons/category badges, dark-mode badge contrast, and `/posts`-only search bar.
