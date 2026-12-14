# nullBlog Plugin Development Guide

Guide for building local plugins for `nullBlog`. Plugins are discovered automatically from `plugins/<slug>/plugin.json` and managed in `/admin/settings?tab=plugins`.

## 1. Directory Structure

Each plugin lives in `plugins/<slug>/`. The directory name must match the `slug` in `plugin.json` and use only lowercase letters, numbers, and hyphens (`/^[a-z0-9-]+$/`).

```text
plugins/
  my-plugin/
    plugin.json           # Required manifest
    src/                  # PSR-4 classes mapped to manifest.namespace
      MyPlugin.php        # Entry class implementing App\Core\PluginInterface
    views/                # Optional PHP templates rendered via View::renderPlugin()
      admin/
        index.php
      frontend/
        page.php
```

## 2. Manifest (`plugin.json`)

Required fields: `slug`, `name`, `namespace`, `entry`.

```json
{
    "slug": "my-plugin",
    "name": "My Plugin",
    "version": "1.0.0",
    "description": "Short summary shown in Admin Settings > Plugins.",
    "author": "Your Name",
    "namespace": "Plugins\\MyPlugin\\",
    "entry": "Plugins\\MyPlugin\\MyPlugin",
    "requires_php": "8.4"
}
```

`PluginManager` registers a PSR-4 autoloader mapping `namespace` to `plugins/<slug>/src/` when installing, uninstalling, or booting active plugins, and enforces `requires_php` version constraints (e.g., `"8.4"` or `">=8.4"`) during install, activation, and boot.

## 3. Entry Class (`App\Core\PluginInterface`)

Your `entry` class must implement `App\Core\PluginInterface`:

```php
<?php

declare(strict_types=1);

namespace Plugins\MyPlugin;

use App\Core\PluginInterface;
use App\Core\Router;
use PDO;

class MyPlugin implements PluginInterface
{
    public function install(PDO $pdo): void
    {
        // Create plugin tables and seed initial data
    }

    public function uninstall(PDO $pdo): void
    {
        // Drop plugin tables and clean up state
    }

    public function boot(Router $router): void
    {
        // Register routes and hooks while plugin is active
    }
}
```

### Lifecycle
1. **Install** (`POST /admin/plugins/{slug}/install`): calls `install(PDO $pdo)` and inserts a row into `plugins` (`status = 'inactive'`).
2. **Activate** (`POST /admin/plugins/{slug}/activate`): sets `status = 'active'`. On subsequent requests, `public/index.php` calls `PluginManager::bootActive($router)`, which invokes `boot($router)`.
3. **Deactivate** (`POST /admin/plugins/{slug}/deactivate`): sets `status = 'inactive'`. Tables and data remain intact; `boot()` is no longer called.
4. **Uninstall** (`POST /admin/plugins/{slug}/uninstall`): calls `uninstall(PDO $pdo)` and deletes the row from `plugins`.

## 4. Database & ORM

- Prefix plugin tables with `plg_<slug>_` (for example, `plg_seo_audits` or `plg_gallery_items`) to avoid collisions with core tables.
- Use `InnoDB`, `utf8mb4`, `utf8mb4_unicode_ci`, and 24-hour `DATETIME` columns (`YYYY-MM-DD HH:MM:SS`).
- Use `App\Config\Database::connection()` for PDO queries with prepared statements, or extend `App\Core\Model`:

```php
<?php

declare(strict_types=1);

namespace Plugins\MyPlugin;

use App\Core\Model;

class Item extends Model
{
    protected static string $table = 'plg_my_plugin_items';
    protected static array $fillable = ['title', 'slug', 'body'];
}
```

## 5. Routing

Register routes inside `boot(Router $router)`:

```php
// Public frontend route
$router->get('/my-page', static function (): void {
    View::renderPlugin('my-plugin', 'frontend/page', [
        'title' => 'My Page',
    ]);
});

// Protected admin route
$router->get('/admin/my-plugin', static function (): void {
    if (!Auth::check()) {
        http_response_code(302);
        header('Location: /admin/login');
        return;
    }

    View::renderPlugin('my-plugin', 'admin/index', [
        'title'     => 'My Plugin',
        'activeNav' => 'my-plugin',
    ], 'admin/layout', false);
});
```

- Dynamic parameters are supported using `{param}` (for example, `/pages/{slug}`).
- All `POST` routes are automatically verified by `Router` for a valid `_csrf` token (`403 Forbidden` if missing/invalid). Always include `<?= \App\Core\Security::csrfField() ?>` inside every `POST` form.
- Only `GET`, `HEAD`, and `POST` methods are permitted by `Router`.

## 6. Views (`View::renderPlugin()`)

```php
View::renderPlugin(
    string $pluginSlug,
    string $template,         // relative to plugins/<slug>/views/ without .php
    array $data = [],
    ?string $layout = 'layouts/main',
    bool $themed = true
);
```

- **Frontend views**: keep defaults (`$layout = 'layouts/main'`, `$themed = true`) so the active frontend theme and light/dark mode wrap your plugin output.
- **Admin views**: pass `$layout = 'admin/layout'` and `$themed = false` so the static sharp-cornered Admin UI wraps your plugin page. Reuse `.admin-card`, `.admin-table-wrap`, `.admin-btn`, `.admin-btn-icon`, `.admin-icon`, and `.admin-btn-group` for visual consistency.
- Escape all dynamic output with `View::e($value)`.
- Format timestamps in 24-hour format with `App\Model\Post::formatTimestamp($ts)`.
- Surface lifecycle or action errors using `Session::flash()` rather than URL query parameters.

### Plugin Settings Tab Convention

Place plugin-specific settings on a **Settings** tab inside the plugin's own Admin page (`/admin/<slug>?tab=settings`) rather than in core `/admin/settings`:
- Wrap the plugin admin view in `<div class="admin-tabs-shell" data-settings-tabs>` with `role="tablist"` / `role="tab"` (`data-tab-target`) and `role="tabpanel"` (`data-tab-panel`) elements — `admin.js` automatically handles tab switching, arrow-key navigation, and `?tab=` URL persistence.
- Store plugin settings in the `settings` table prefixed with `plg_<slug>_*` via `Setting::getValue()` / `Setting::setValue()`, and clean them up in `uninstall(PDO $pdo)`.
- Register `POST /admin/<slug>/settings` (protected by `Auth::check()` and CSRF) and redirect back to `/admin/<slug>?tab=settings&saved=1`.

## 7. Core Hooks (`App\Core\Hooks`)

Register callbacks in `boot()` using `Hooks::addAction($event, $cb, $priority)` and `Hooks::addFilter($event, $cb, $priority)` (lower priority runs first; default `10`).

### Available Filters

| Hook | Payload | Purpose |
| --- | --- | --- |
| `admin.nav` | `array<int, array{key: string, href: string, label: string}>` | Add links to the static Admin sidebar. |
| `admin.dashboard.widgets` | `array<int, array{title: string, summary?: string, meta?: string, actions?: array}>` | Add summary cards to the Admin Dashboard (`/admin`). |
| `frontend.nav` | `array<int, array{href: string, label: string}>` | Add links to the public header navigation. |
| `post.content.raw` | `string $text, string $format, array $context` | Transform raw Markdown or Rich Text before rendering (for example, expanding shortcodes). |
| `post.content.render` | `string $html, string $format, array $context` | Transform rendered post HTML (`$context` includes `post` and `field`: `content` or `sub_content`). |

Example (`admin.nav`):

```php
Hooks::addFilter('admin.nav', static function (array $items): array {
    $items[] = [
        'key'   => 'my-plugin',
        'href'  => '/admin/my-plugin',
        'label' => 'My Plugin',
    ];
    return $items;
});
```

Example (`admin.dashboard.widgets` gated by a `show_on_dashboard` setting):

```php
Hooks::addFilter('admin.dashboard.widgets', static function (array $widgets): array {
    if ((Setting::getValue('plg_my_plugin_show_on_dashboard', '1') ?? '1') !== '1') {
        return $widgets;
    }

    $widgets[] = [
        'title'   => 'My Plugin',
        'summary' => '12 items tracked.',
        'meta'    => 'Updated 2026-12-13 19:30:00',
        'actions' => [
            ['label' => 'Open', 'href' => '/admin/my-plugin', 'primary' => true],
            ['label' => 'Settings', 'href' => '/admin/my-plugin?tab=settings'],
        ],
    ];

    return $widgets;
});
```

### Available Actions

| Hook | Arguments | Purpose |
| --- | --- | --- |
| `frontend.head` | `array $context` (`title`, `post`, `site`) | Output tags inside `<head>` on frontend pages (for example, `<meta>` / Open Graph tags on single posts). |
| `frontend.footer` | `array $context` (`title`, `post`, `site`) | Output markup or scripts before `</body>` on frontend pages. |
| `frontend.footer.links` | *(none)* | Add links to the frontend footer navigation. |
| `posts.index.before` | `array $posts` | Output content above the blog post listing. |
| `posts.index.after` | `array $posts` | Output content below the blog post listing. |
| `post.card.meta` | `array $post` | Output metadata inside each post card's `.post-meta`. |
| `post.card.footer` | `array $post` | Output elements inside each post card's footer. |
| `post.show.meta` | `array $post` | Output metadata inside a single post's `.post-meta` (e.g., reading time). |
| `post.show.before_content` | `array $post` | Output content before a single post's sub-content and body. |
| `post.show.after_content` | `array $post` | Output content after a single post's body (e.g., galleries, related posts, comments). |
| `admin.post.form.fields` | `array $post` | Add custom form fields to the Admin Create/Edit Post form. |
| `post.saved` | `int $postId, array $data` | Run logic after a post is created or updated in Admin. |
| `post.deleted` | `int $postId` | Run cleanup after a post is deleted in Admin. |

> For the exact `$post` array shape passed by `PostController::show()` into single post views and hooks, see the **Single Post View Data Contract** section in [README.md](README.md) and the header docblock in `src/View/posts/show.php`.

## 8. Security & Compatibility Requirements

- **Auth**: Check `App\Core\Auth::check()` at the start of every `/admin/*` handler.
- **CSRF**: Include `Security::csrfField()` in every `POST` form.
- **SQL Injection**: Use PDO prepared statements or `App\Core\Model` with `$fillable`. Never interpolate user input into SQL.
- **XSS**: Escape output with `View::e()`. For Markdown or rich HTML, use `App\Core\ContentRenderer::render()`.
- **CSP**: `Content-Security-Policy` enforces `script-src 'self' 'nonce-...'`. Do not use inline event attributes (`onclick`, `onchange`) or un-nonced `<script>` tags.
- **Accessibility**: Use semantic HTML (`<section>`, `<article>`, `<header>`, `<footer>`, `<figure>`, `<time>`, `<table caption>` + `scope="col"`).

## 9. Reference Example

See `plugins/seo-audit/` for a complete working plugin implementing:
- `plugin.json` manifest with `requires_php`
- Custom PDO table (`plg_seo_audits`) created on install and dropped on uninstall
- `admin.nav` sidebar registration, `admin.dashboard.widgets` dashboard card, `frontend.head` SEO/Open Graph meta tags, and `post.saved` automatic auditing
- Tabbed admin UI (`/admin/seo-audit` + `/admin/seo-audit?tab=settings`) and protected `POST` routes (`/admin/seo-audit/run`, `/admin/seo-audit/settings`) rendered with `View::renderPlugin()`
