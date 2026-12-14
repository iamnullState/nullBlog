# nullBlog

Old school blog with a touch of new school.

Lightweight PHP 8.4+ MVC blog with PSR-4 namespacing, page routing, `.env` configuration, lazy PDO database access, a frontend theme/template override system, a static admin UI, and light/dark mode support.

## Structure

- `bin/migrate.php` - CLI schema migration script (`ddev php bin/migrate.php`)
- `public/index.php` - Front controller
- `public/themes/<slug>/style.css` - Theme stylesheets
- `public/assets/css/admin.css` - Static backend stylesheet
- `public/assets/js/app.js` - Bundled frontend script (light/dark mode, theme selector, fluid media lightbox modal)
- `public/assets/js/admin.js` - Bundled admin script (light/dark mode, Rich Text/Markdown editor, tag chips, right offcanvas media picker)
- `src/Config/bootstrap.php` - Autoloader, `.env` loader, error reporting, DB config
- `src/Config/Database.php` - Lazy PDO connection manager
- `src/Config/Schema.php` - Unified schema creator/migrator (`users`, `categories`, `tags`, `media`, `posts`, `post_tags`, `post_media`, `settings`, `plugins`)
- `src/Config/routes.php` - Route definitions
- `src/Core/` - `Router`, `View`, `Controller`, `Theme`, `Security`, `Session`, `Auth`, `Model`, `Installer`, `MediaUploader`, `ContentRenderer`, `Hooks`, `PluginInterface`, `PluginManager`
- `src/Controller/` - `HomeController`, `PostController`, `AdminController`, `AdminPostController`, `AdminPluginController`, `AuthController`, `ThemeController`, `InstallController`, `MediaController`
- `src/Model/` - `Post`, `Category`, `Tag`, `Media`, `User`, `Setting`, `Plugin`
- `src/View/` - Base frontend views/layouts/partials (`partials/ui/` components), static `admin/` views, and `install/` wizard views
- `themes/<slug>/` - Theme manifest (`theme.php`) and optional template overrides (`views/`)
- `plugins/<slug>/` - Local plugins discovered via `plugin.json` (see [PLUGIN.md](PLUGIN.md))

## Setup

1. Start the environment (e.g., `ddev start`).
2. Visit `/install` to run the first-time install wizard (creates the database if needed, builds `users`/`posts`/`settings` tables, seeds the admin user and optional sample posts via PDO, writes `.env` with `0600` permissions, and creates `storage/installed.lock` to lock `/install`).
3. Visit `/` for the frontend and `/admin/login` for the backend.

## Routes

- `GET /install` - First-time install wizard (disabled once installed)
- `POST /install` - Execute database setup and seeding (CSRF protected)
- `GET /` - Home page
- `GET /about` - About page
- `GET /policies` - Data policy, terms of use, and contact for queries with 24-hour posted/revised timestamps
- `GET /posts` - Posts listing
- `GET /posts/{slug}` - Single post view
- `POST /theme` - Switch visitor frontend theme (cookie, CSRF protected)
- `GET /admin/login` - Admin login form
- `POST /admin/login` - Authenticate admin (rate-limited, CSRF protected)
- `POST /admin/logout` - Destroy admin session (CSRF protected)
- `GET /admin` - Admin dashboard (protected)
- `GET /admin/posts` - List posts (protected)
- `GET /admin/posts/create` - Create post form (protected)
- `POST /admin/posts` - Save new post (protected, CSRF protected)
- `GET /admin/posts/{id}/edit` - Edit post form (protected)
- `POST /admin/posts/{id}` - Update post (protected, CSRF protected)
- `POST /admin/posts/{id}/delete` - Delete post (protected, CSRF protected)
- `GET /admin/media` - Media library and image uploader (protected)
- `POST /admin/media` - Upload, strip metadata, convert to WebP (protected, CSRF protected)
- `POST /admin/media/{id}/delete` - Delete media record and file (protected, CSRF protected)
- `GET /admin/plugins` - Redirects to `/admin/settings?tab=plugins` (protected)
- `POST /admin/plugins/{slug}/{install|activate|deactivate|uninstall}` - Plugin lifecycle actions (protected, CSRF protected)
- `GET /admin/themes` - Redirects to `/admin/settings?tab=blog#themes` (protected)
- `POST /admin/themes` - Set site-wide frontend theme (protected, CSRF protected)
- `GET /admin/settings` - Tabbed settings: Blog (name, tagline, home route, editor mode, frontend theme), Admin Profile (avatar, bio, username, social links), Policies, Categories, and Plugins (protected)
- `POST /admin/settings` - Save preferences and profile (protected, CSRF protected)
- `POST /admin/settings/categories` - Create category (protected, CSRF protected)
- `POST /admin/settings/categories/{id}` - Update category (protected, CSRF protected)
- `POST /admin/settings/categories/{id}/delete` - Delete category (protected, CSRF protected)

## Security

- **Access Control & Auth**: Admin routes require an authenticated session (`Auth::check()`). Credentials are stored as a password hash in `.env` with no defaults, constant-time checks, generic login errors, and per-IP failed-login lockout (5 attempts / 15 min).
- **Sessions & Cookies**: Strict cookie-only sessions (`HttpOnly`, `SameSite=Lax`, `Secure` over HTTPS), idle timeout (`SESSION_LIFETIME`), session ID regeneration on login, and full destruction on logout.
- **CSRF**: Automatic token verification on all `POST` requests in `Router`.
- **Headers & CSP**: `Content-Security-Policy` with per-request script nonces, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `HSTS` over HTTPS, `Cache-Control: no-store` on `/admin*`, and `X-Powered-By` removed.
- **Input & Error Handling**: HTTP method allowlist (`GET`, `HEAD`, `POST`), prepared PDO queries, HTML escaping (`View::e()`), slug allowlist validation, view/theme path-traversal checks, safe redirect validation, and internal error logging to `storage/logs/app.log` without exposing stack traces when `APP_DEBUG=false`.

## Themes & Templates

- Themes live in `themes/<slug>/` with a `theme.php` metadata file and optional `views/` overrides.
- Frontend templates resolve from `themes/<active>/views/` first, then fall back to `src/View/`.
- Active theme precedence: visitor cookie -> `storage/settings.json` -> `APP_THEME` in `.env` -> `default`.
- Backend views render via `View::renderAdmin()` and are unaffected by frontend themes.
- Both frontend themes and the static admin UI support light and dark mode via `[data-color-mode]` CSS variables and `localStorage`.

## Single Post View Data Contract (`GET /posts/{slug}`)

`PostController::show(string $slug)` fetches the post via `Post::findBySlug($slug)` (which runs `Post::attachRelations()`) and renders `src/View/posts/show.php` wrapped in `layouts/main.php`.

Top-level view variables:
- `$title` (`string`): Post title (also used in `<title>`).
- `$post` (`array`): Hydrated post record containing:
  - Core columns: `id`, `user_id`, `category_id`, `featured_media_id`, `title`, `subject`, `slug`, `sub_content`, `content`, `content_format` (`'markdown'` or `'richtext'`), `status`, `published_at`, `created_at`, `updated_at`.
  - Attached fields:
    - `timestamp_24h` (`string`): 24-hour formatted timestamp (`YYYY-MM-DD HH:MM:SS`) from `published_at` or `created_at`.
    - `author` (`string|null`): Author username resolved from `users`.
    - `category` (`array|null`): Category row (`id`, `name`, `slug`, `description`).
    - `featured_media` (`array|null`): Media row (`id`, `filename`, `relative_path`, `mime_type`, `file_size`, `width`, `height`, `alt_text`).
    - `tags` (`array<int, array>`): Attached tag rows (`id`, `name`, `slug`).

Rendered output & hooks:
- `layouts/main.php` passes `$pageContext = ['title' => $title, 'post' => $post, 'site' => $site]` to `frontend.head` and `frontend.footer`.
- `posts/show.php` renders breadcrumbs, title, subject, 24-hour timestamp, author, category badge, tag badges, float-right lightbox thumbnail (`featured_media`), `sub_content`, and `content` (both passed through `ContentRenderer::render()` with `post.content.raw` and `post.content.render` filters).
- Single-post action hooks fired: `post.show.meta`, `post.show.before_content`, and `post.show.after_content`.
