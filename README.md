# nullBlog

Old school blog with a touch of new school.

Lightweight PHP 8.4+ MVC blog with PSR-4 namespacing, page routing, `.env` configuration, lazy PDO database access, a frontend theme/template override system, a static admin UI, and light/dark mode support.

## Structure

- `bin/app-key.php` - CLI 256-bit `APP_KEY` generator (`php bin/app-key.php --write`)
- `bin/migrate.php` - CLI schema migration script (`ddev php bin/migrate.php`)
- `bin/test.php` - Automated CLI test suite (`php bin/test.php`)
- `public/index.php` - Front controller
- `public/themes/<slug>/style.css` - Theme stylesheets
- `public/assets/css/admin.css` - Static backend stylesheet
- `public/assets/js/app.js` - Bundled frontend script (light/dark mode, mobile hamburger nav, fluid media lightbox modal with SVG close, single-post copy-link, mobile tag expand, code-block copy, scroll-to-top)
- `public/assets/js/admin.js` - Bundled admin script (light/dark mode, collapsible sidebar, settings tabs, Rich Text/Markdown editor, live word/reading-time counter, auto-slug, `Cmd/Ctrl+S` save shortcut, tag chips, delete confirmations, right offcanvas media picker)
- `src/Config/bootstrap.php` - Autoloader, `.env` loader, `APP_KEY` boot enforcement, error reporting, DB config
- `src/Config/Database.php` - Lazy PDO connection manager
- `src/Config/Schema.php` - Unified schema creator/migrator (`users`, `categories`, `tags`, `media`, `posts`, `post_tags`, `post_media`, `settings`, `plugins`)
- `src/Config/routes.php` - Route definitions
- `src/Core/` - `Router`, `View`, `Controller`, `Theme`, `Security`, `Session`, `Auth`, `AppKey`, `Password`, `Model`, `Installer`, `MediaUploader`, `ContentRenderer`, `Hooks`, `PluginInterface`, `PluginManager`
- `src/Controller/` - `HomeController`, `PostController`, `FeedController`, `AdminController`, `AdminPostController`, `AdminPluginController`, `AuthController`, `ThemeController`, `InstallController`, `MediaController`
- `src/Model/` - `Post`, `Category`, `Tag`, `Media`, `User`, `Setting`, `Plugin`
- `src/View/` - Base frontend views/layouts/partials (`partials/ui/` components), static `admin/` views, standalone `auth/layout.php`, and `install/` wizard views
- `themes/<slug>/` - Theme manifest (`theme.php`) and optional template overrides (`views/`)
- `plugins/<slug>/` - Local plugins discovered via `plugin.json` (see [PLUGIN.md](PLUGIN.md))
- `MILESTONES.md` - High-level project milestones and roadmap
- `TASKLIST.md` - Living tracker of audit fixes, build updates, and backlog items
- `CHANGELOG.md` - Chronological log of all notable changes

## Setup

1. Start the environment (e.g., `ddev start`).
2. **Option A — First-Time Install Wizard**: Visit `/install` to create the database if needed, build all schema tables (`users`, `categories`, `tags`, `media`, `posts`, `post_tags`, `post_media`, `settings`, `plugins`), generate a 256-bit `APP_KEY`, create an OWASP-compliant `APP_KEY`-peppered Argon2id admin password, seed optional sample posts, write `.env` (`0600`), and lock `/install` (`storage/installed.lock`).
3. **Option B — Manual `.env` Setup**: Copy `.env.example` to `.env`, generate `APP_KEY` with `php bin/app-key.php --write` (or `ddev php bin/app-key.php --write`), run `ddev php bin/migrate.php`, and visit `/admin/login` (which redirects to `/admin/setup-password` to create an OWASP-compliant admin password).
4. Visit `/` for the frontend and `/admin/login` for the backend.
5. Optional: tune `SESSION_LIFETIME` and `MEDIA_MAX_BYTES` in `.env` (see `.env.example`).

## CLI Commands

- `php bin/app-key.php --write` - Generate and write a 256-bit `APP_KEY` into `.env` (`0600`)
- `ddev php bin/migrate.php` - Create or safely upgrade all database tables via `App\Config\Schema`
- `php bin/test.php` - Run the zero-dependency automated CLI test suite (`AppKey`, `Password`, `Security`, `ContentRenderer`, `Router`, `Hooks`, `Auth`, `Post`)

## Routes

- `GET /install` - First-time install wizard (disabled once installed)
- `POST /install` - Execute database setup and seeding (CSRF protected)
- `GET /` - Home page
- `GET /about` - About page
- `GET /policies` - Data policy, terms of use, and contact for queries with 24-hour posted/revised timestamps
- `GET /posts` - Posts listing
- `GET /posts/{slug}` - Single post view
- `GET /feed.xml` - RSS 2.0 feed of latest published posts
- `GET /feed.json` - JSON Feed 1.1 of latest published posts
- `GET /sitemap.xml` - XML sitemap of public pages and published posts
- `GET /robots.txt` - Crawler directives disallowing `/admin/` and `/install` and referencing `/sitemap.xml`
- `POST /theme` - Switch visitor frontend theme (cookie, CSRF protected)
- `GET /admin/setup-password` - Initial OWASP admin password setup form (locked with `403` once configured)
- `POST /admin/setup-password` - Create `APP_KEY`-peppered Argon2id admin password (CSRF protected, locked once configured)
- `GET /admin/login` - Admin login form (redirects to `/admin/setup-password` if unconfigured)
- `POST /admin/login` - Authenticate admin (rate-limited, CSRF protected)
- `POST /admin/logout` - Destroy admin session (CSRF protected)
- `GET /admin` - Admin dashboard (protected)
- `GET /admin/posts` - List, search, and filter posts by status with pagination (protected)
- `GET /admin/posts/create` - Create post form (protected)
- `POST /admin/posts` - Save new post (protected, CSRF protected)
- `GET /admin/posts/{id}/edit` - Edit post form (protected)
- `POST /admin/posts/{id}` - Update post (protected, CSRF protected)
- `POST /admin/posts/{id}/pin` - Toggle pinned/sticky status for a post (protected, CSRF protected)
- `POST /admin/posts/{id}/delete` - Delete post (protected, CSRF protected)
- `GET /admin/media` - Media library and image uploader (protected)
- `GET /admin/media/json` - JSON media feed for the post editor offcanvas picker (protected)
- `POST /admin/media` - Upload, strip metadata, convert to WebP (protected, CSRF protected)
- `POST /admin/media/{id}` - Update media alt text (protected, CSRF protected)
- `POST /admin/media/{id}/delete` - Delete media record and file (protected, CSRF protected)
- `GET /admin/plugins` - Redirects to `/admin/settings?tab=plugins` (protected)
- `POST /admin/plugins/{slug}/{install|activate|deactivate|uninstall}` - Plugin lifecycle actions (protected, CSRF protected)
- `GET /admin/themes` - Redirects to `/admin/settings?tab=blog#themes` (protected)
- `POST /admin/themes` - Set site-wide frontend theme (protected, CSRF protected)
- `GET /admin/settings` - Tabbed settings: Blog (name, tagline, home route, editor mode, frontend theme), Admin Profile (avatar, bio, username, social links), Policies, Categories, and Plugins (protected)
- `POST /admin/settings` - Save preferences and profile (protected, CSRF protected)
- `POST /admin/settings/password` - Rotate admin password with OWASP validation and `APP_KEY` + Argon2id (protected, CSRF protected)
- `POST /admin/settings/categories` - Create category (protected, CSRF protected)
- `POST /admin/settings/categories/{id}` - Update category (protected, CSRF protected)
- `POST /admin/settings/categories/{id}/delete` - Delete category (protected, CSRF protected)
- `POST /admin/settings/tags/prune` - Delete unused orphan tags (protected, CSRF protected)

## Security

- **Access Control & Auth**: HTTP boot requires a 256-bit `APP_KEY` in `.env` (`php bin/app-key.php --write`). Admin passwords are validated against OWASP standards (12–128 chars, 3+ character classes, no repeated-char runs, username/email exclusion, common-password blocklist) and hashed using `APP_KEY` HMAC-SHA256 peppering + Argon2id (`PASSWORD_ARGON2ID`). Admin routes require an authenticated session (`Auth::check()`), unpublished draft posts return `404` to public visitors while allowing authenticated admin previews, and login enforces constant-time uniform-timing checks, generic errors, and per-IP lockout (5 attempts / 15 min).
- **Sessions & Cookies**: Strict cookie-only sessions (`HttpOnly`, `SameSite=Lax`, `Secure` over HTTPS), idle timeout (`SESSION_LIFETIME`), session ID regeneration on login, and full destruction on logout.
- **CSRF**: Automatic token verification on all `POST` requests in `Router`.
- **Headers & CSP**: `Content-Security-Policy` with per-request script nonces, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `HSTS` over HTTPS, `Cache-Control: no-store` on `/admin*`, and `X-Powered-By` removed.
- **Input & Error Handling**: HTTP method allowlist (`GET`, `HEAD`, `POST`), prepared PDO queries, HTML escaping (`View::e()`), slug allowlist validation, view/theme path-traversal checks, safe redirect validation, and internal error logging to `storage/logs/app.log` without exposing stack traces when `APP_DEBUG=false`.

## Themes & Templates

- Themes live in `themes/<slug>/` with a `theme.php` metadata file and optional `views/` overrides.
- Frontend templates resolve from `themes/<active>/views/` first, then fall back to `src/View/`.
- Active theme precedence: visitor cookie -> `storage/settings.json` -> `APP_THEME` in `.env` -> `default`.
- Backend views render via `View::renderAdmin()` using a sharp-cornered (`0px` radius) static Admin UI with compact accessible SVG icon buttons (`.admin-btn-icon`), unaffected by frontend themes.
- Both frontend themes and the static Admin UI support light and dark mode via `[data-color-mode]` CSS variables and `localStorage`, styled in a neutral slate, dark-grey, and off-white palette.
- The `default` theme features a 2-column layout (20% sticky left sidebar with bottom-aligned copyright/Policies footer, 80% content) with borderless bold sidebar links, post tags (single-row `+N` on mobile), and post body headings (`h2`–`h4`) rotating through 6 accent colors, pinned post cards, and a responsive 40%/60% mobile Author Card (`4px` avatar radius).

## Single Post View Data Contract (`GET /posts/{slug}`)

`PostController::show(string $slug)` fetches the post via `Post::findBySlug($slug)` (which runs `Post::attachRelations()`), returns `404` to unauthenticated visitors if `status !== 'published'` (allowing authenticated admins to preview drafts), and renders `posts/show.php` wrapped in `layouts/main.php`.

Top-level view variables:
- `$title` (`string`): Post title (also used in `<title>`).
- `$isDraftPreview` (`bool`): `true` when an authenticated admin is previewing an unpublished draft.
- `$adjacent` (`array{prev: ?array, next: ?array}`): Adjacent published posts (`id`, `title`, `slug`) from `Post::adjacentPublished()`.
- `$post` (`array`): Hydrated post record containing:
  - Core columns: `id`, `user_id`, `category_id`, `featured_media_id`, `title`, `subject`, `slug`, `sub_content`, `content`, `content_format` (`'markdown'` or `'richtext'`), `status`, `is_pinned` (`0` or `1`), `published_at`, `created_at`, `updated_at`.
  - Attached fields:
    - `timestamp_24h` (`string`): 24-hour formatted timestamp (`YYYY-MM-DD HH:MM:SS`) from `published_at` or `created_at`.
    - `reading_time_minutes` (`int`): Estimated reading time in minutes (minimum `1`, at 200 WPM).
    - `author` (`string|null`): Author username resolved from `users`.
    - `category` (`array|null`): Category row (`id`, `name`, `slug`, `description`).
    - `featured_media` (`array|null`): Media row (`id`, `filename`, `relative_path`, `mime_type`, `file_size`, `width`, `height`, `alt_text`).
    - `tags` (`array<int, array>`): Attached tag rows (`id`, `name`, `slug`).

Rendered output & hooks:
- `layouts/main.php` passes `$pageContext = ['title' => $title, 'post' => $post, 'site' => $site]` to `frontend.head` and `frontend.footer`.
- `posts/show.php` renders breadcrumbs, title, subject, author, category badge, tag badges, `sub_content`, and `content` (both passed through `ContentRenderer::render()` with `post.content.raw` and `post.content.render` filters). In the `default` theme (`themes/default/views/posts/show.php`), the featured header card displays the bold muted 24-hour timestamp (`.post-feature-time`) and an SVG-only share action row (`.post-share-actions` with Copy Link, Bluesky, X, and Email) at the bottom-right.
- Single-post action hooks fired: `post.show.meta`, `post.show.before_content`, and `post.show.after_content`.
