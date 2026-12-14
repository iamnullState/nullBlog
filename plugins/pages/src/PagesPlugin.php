<?php

declare(strict_types=1);

namespace Plugins\Pages;

use App\Core\Auth;
use App\Core\Hooks;
use App\Core\PluginInterface;
use App\Core\Router;
use App\Core\Security;
use App\Core\Session;
use App\Core\View;
use App\Model\Media;
use App\Model\Setting;
use App\Model\Tag;
use PDO;

class PagesPlugin implements PluginInterface
{
    /** @var array<string, mixed>|null */
    private static ?array $activePublicPage = null;

    public function install(PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `plg_pages_items` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `title` VARCHAR(255) NOT NULL,
                `slug` VARCHAR(160) NOT NULL UNIQUE,
                `subtitle` VARCHAR(255) NULL,
                `featured_media_id` INT UNSIGNED NULL,
                `tags` TEXT NULL,
                `content` LONGTEXT NOT NULL,
                `content_format` ENUM('markdown', 'richtext') NOT NULL DEFAULT 'markdown',
                `status` ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
                `show_in_nav` TINYINT(1) NOT NULL DEFAULT 0,
                `parent_id` INT UNSIGNED NULL,
                `nav_order` INT NOT NULL DEFAULT 0,
                `published_at` DATETIME NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_plg_pages_status_nav` (`status`, `show_in_nav`, `nav_order`),
                INDEX `idx_plg_pages_parent` (`parent_id`),
                CONSTRAINT `fk_plg_pages_featured_media` FOREIGN KEY (`featured_media_id`) REFERENCES `media`(`id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function uninstall(PDO $pdo): void
    {
        $pdo->exec('DROP TABLE IF EXISTS `plg_pages_items`');
        $stmt = $pdo->prepare("DELETE FROM `settings` WHERE `setting_key` LIKE 'plg_pages_%'");
        $stmt->execute();
    }

    public function boot(Router $router): void
    {
        // Add Pages link to static Admin sidebar
        Hooks::addFilter('admin.nav', static function (array $items): array {
            $items[] = [
                'key'   => 'pages',
                'href'  => '/admin/pages',
                'label' => 'Pages',
            ];
            return $items;
        });

        // Add Pages widget to Admin Dashboard when enabled
        Hooks::addFilter('admin.dashboard.widgets', static function (array $widgets): array {
            $cfg = Page::settings();
            if (!$cfg['show_on_dashboard']) {
                return $widgets;
            }

            try {
                $stats = Page::stats();
                $summary = $stats['total'] > 0
                    ? "{$stats['published']} published, {$stats['draft']} draft ({$stats['total']} total)."
                    : 'No custom pages created yet.';
                $meta = $stats['in_nav'] > 0
                    ? "{$stats['in_nav']} page(s) shown in public navigation."
                    : 'Pages are accessible at /p/{slug}.';
            } catch (\Throwable) {
                $summary = 'Page statistics unavailable.';
                $meta = '';
            }

            $widgets[] = [
                'title'   => 'Pages',
                'summary' => $summary,
                'meta'    => $meta,
                'actions' => [
                    ['label' => 'Manage Pages', 'href' => '/admin/pages', 'primary' => true],
                    ['label' => 'New Page', 'href' => '/admin/pages/create'],
                    ['label' => 'Settings', 'href' => '/admin/pages?tab=settings'],
                ],
            ];

            return $widgets;
        });

        // Inject published pages flagged for navigation into frontend header/sidebar nav
        Hooks::addFilter('frontend.nav', static function (array $items): array {
            try {
                foreach (Page::publishedNavTree() as $node) {
                    $items[] = $node;
                }
            } catch (\Throwable) {
                // Ignore if table is unavailable during maintenance
            }

            return $items;
        });

        // Output basic SEO / Open Graph meta tags when viewing a plugin page
        Hooks::addAction('frontend.head', static function (): void {
            $page = self::$activePublicPage;
            if (!is_array($page) || empty($page['title'])) {
                return;
            }

            $title = trim((string) $page['title']);
            $rawDesc = trim(strip_tags((string) (($page['subtitle'] ?? '') !== '' ? $page['subtitle'] : ($page['content'] ?? ''))));
            $desc = mb_strlen($rawDesc) > 160 ? mb_substr($rawDesc, 0, 157) . '...' : $rawDesc;

            if ($desc !== '') {
                echo '<meta name="description" content="' . View::e($desc) . '">' . "\n";
                echo '<meta property="og:description" content="' . View::e($desc) . '">' . "\n";
            }
            echo '<meta property="og:title" content="' . View::e($title) . '">' . "\n";
            echo '<meta property="og:type" content="website">' . "\n";

            if (!empty($page['featured_media']['relative_path'])) {
                $scheme = Security::isHttps() ? 'https' : 'http';
                $host = preg_replace('/[^a-zA-Z0-9.\-:]/', '', trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'))) ?: 'localhost';
                $imgPath = (string) $page['featured_media']['relative_path'];
                $imgUrl = str_starts_with($imgPath, 'http') ? $imgPath : ($scheme . '://' . $host . $imgPath);
                echo '<meta property="og:image" content="' . View::e($imgUrl) . '">' . "\n";
            }
        });

        // Public frontend page route: /p/{slug}
        $router->get('/p/{slug}', static function (string $slug): void {
            $page = Page::findBySlug($slug);

            if ($page === null || (($page['status'] ?? 'draft') !== 'published' && !Auth::check())) {
                http_response_code(404);
                View::render('errors/404', [
                    'title'   => 'Page Not Found',
                    'message' => 'The requested page could not be found.',
                ]);
                return;
            }

            self::$activePublicPage = $page;

            View::renderPlugin('pages', 'frontend/show', [
                'title'     => (string) $page['title'],
                'page'      => $page,
                'ancestors' => Page::ancestors($page),
                'pluginCfg' => Page::settings(),
                'isPreview' => ($page['status'] ?? 'draft') !== 'published',
            ]);
        });

        // Admin: List pages + Settings tab
        $router->get('/admin/pages', static function (): void {
            if (!self::requireAdmin()) {
                return;
            }

            $rawTab = trim((string) ($_GET['tab'] ?? 'pages'));
            $activeTab = in_array($rawTab, ['pages', 'settings'], true) ? $rawTab : 'pages';
            $search = trim((string) ($_GET['q'] ?? ''));
            $status = trim((string) ($_GET['status'] ?? ''));
            if (!in_array($status, ['draft', 'published'], true)) {
                $status = '';
            }

            View::renderPlugin('pages', 'admin/index', [
                'title'      => 'Pages',
                'activeNav'  => 'pages',
                'activeTab'  => $activeTab,
                'pages'      => Page::allAdmin($search, $status),
                'search'     => $search,
                'status'     => $status,
                'pluginCfg'  => Page::settings(),
                'flashOk'    => Session::getFlash('pages_ok'),
                'flashError' => Session::getFlash('pages_error'),
                'saved'      => isset($_GET['saved']),
            ], 'admin/layout', false);
        });

        // Admin: Create page form
        $router->get('/admin/pages/create', static function (): void {
            if (!self::requireAdmin()) {
                return;
            }

            $cfg = Page::settings();
            $requestedFormat = trim((string) ($_GET['format'] ?? ''));
            $editorMode = in_array($requestedFormat, ['markdown', 'richtext'], true)
                ? $requestedFormat
                : $cfg['default_editor_mode'];

            View::renderPlugin('pages', 'admin/form', [
                'title'             => 'New Page',
                'activeNav'         => 'pages',
                'isEdit'            => false,
                'action'            => '/admin/pages',
                'editorMode'        => $editorMode,
                'commonTags'        => Tag::mostUsed(12),
                'allPagesTree'      => Page::allTree(),
                'excludedParentIds' => [],
                'page'              => [
                    'title'             => '',
                    'slug'              => '',
                    'subtitle'          => '',
                    'featured_media_id' => '',
                    'featured_media'    => null,
                    'tags_csv'          => '',
                    'content'           => '',
                    'content_format'    => $editorMode,
                    'status'            => 'draft',
                    'show_in_nav'       => 0,
                    'parent_id'         => null,
                    'nav_order'         => 0,
                ],
                'errors'            => [],
            ], 'admin/layout', false);
        });

        // Admin: Store new page
        $router->post('/admin/pages', static function (): void {
            if (!self::requireAdmin()) {
                return;
            }

            Page::ensureSchema();
            [$data, $errors] = self::validatePayload($_POST, null);

            if ($errors !== []) {
                http_response_code(422);
                View::renderPlugin('pages', 'admin/form', [
                    'title'             => 'New Page',
                    'activeNav'         => 'pages',
                    'isEdit'            => false,
                    'action'            => '/admin/pages',
                    'editorMode'        => $data['content_format'],
                    'commonTags'        => Tag::mostUsed(12),
                    'allPagesTree'      => Page::allTree(),
                    'excludedParentIds' => [],
                    'page'              => Page::hydrate($data),
                    'errors'            => $errors,
                ], 'admin/layout', false);
                return;
            }

            $newId = Page::create($data);
            self::applySubmittedTree($_POST['nav_tree_json'] ?? '', $newId);
            Session::flash('pages_ok', 'Page created successfully.');
            http_response_code(302);
            header('Location: /admin/pages');
        });

        // Admin: Edit page form
        $router->get('/admin/pages/{id}/edit', static function (string $id): void {
            if (!self::requireAdmin()) {
                return;
            }

            $pageId = (int) $id;
            $page = $pageId > 0 ? Page::findHydrated($pageId) : null;
            if ($page === null) {
                self::notFoundAdmin('Page not found.');
                return;
            }

            $storedFormat = ($page['content_format'] ?? 'markdown') === 'richtext' ? 'richtext' : 'markdown';
            $requestedFormat = trim((string) ($_GET['format'] ?? ''));
            $editorMode = in_array($requestedFormat, ['markdown', 'richtext'], true)
                ? $requestedFormat
                : $storedFormat;

            View::renderPlugin('pages', 'admin/form', [
                'title'             => 'Edit Page',
                'activeNav'         => 'pages',
                'isEdit'            => true,
                'action'            => '/admin/pages/' . $pageId,
                'editorMode'        => $editorMode,
                'commonTags'        => Tag::mostUsed(12),
                'allPagesTree'      => Page::allTree(),
                'excludedParentIds' => array_merge([$pageId], Page::descendantIds($pageId)),
                'page'              => $page,
                'errors'            => [],
            ], 'admin/layout', false);
        });

        // Admin: Update existing page
        $router->post('/admin/pages/{id}', static function (string $id): void {
            if (!self::requireAdmin()) {
                return;
            }

            Page::ensureSchema();
            $pageId = (int) $id;
            $existing = $pageId > 0 ? Page::find($pageId) : null;
            if ($existing === null) {
                self::notFoundAdmin('Page not found.');
                return;
            }

            [$data, $errors] = self::validatePayload($_POST, $existing);

            if ($errors !== []) {
                http_response_code(422);
                $data['id'] = $pageId;
                View::renderPlugin('pages', 'admin/form', [
                    'title'             => 'Edit Page',
                    'activeNav'         => 'pages',
                    'isEdit'            => true,
                    'action'            => '/admin/pages/' . $pageId,
                    'editorMode'        => $data['content_format'],
                    'commonTags'        => Tag::mostUsed(12),
                    'allPagesTree'      => Page::allTree(),
                    'excludedParentIds' => array_merge([$pageId], Page::descendantIds($pageId)),
                    'page'              => Page::hydrate($data),
                    'errors'            => $errors,
                ], 'admin/layout', false);
                return;
            }

            Page::update($pageId, $data);
            self::applySubmittedTree($_POST['nav_tree_json'] ?? '', $pageId);
            Session::flash('pages_ok', 'Page updated successfully.');
            http_response_code(302);
            header('Location: /admin/pages');
        });

        // Admin: Delete page
        $router->post('/admin/pages/{id}/delete', static function (string $id): void {
            if (!self::requireAdmin()) {
                return;
            }

            Page::ensureSchema();
            $pageId = (int) $id;
            $existing = $pageId > 0 ? Page::find($pageId) : null;
            if ($existing !== null) {
                // Re-parent direct children to this page's parent so none are orphaned
                $pdo = \App\Config\Database::connection();
                $reparent = $pdo->prepare('UPDATE `plg_pages_items` SET `parent_id` = :new_parent WHERE `parent_id` = :old_parent');
                $reparent->execute([
                    ':new_parent' => $existing['parent_id'] ?? null,
                    ':old_parent' => $pageId,
                ]);

                Page::delete($pageId);
                Session::flash('pages_ok', 'Page deleted.');
            } else {
                Session::flash('pages_error', 'Page not found.');
            }

            http_response_code(302);
            header('Location: /admin/pages');
        });

        // Admin: Save plugin settings
        $router->post('/admin/pages/settings', static function (): void {
            if (!self::requireAdmin()) {
                return;
            }

            $defaultEditor = trim((string) ($_POST['default_editor_mode'] ?? 'markdown'));
            if (!in_array($defaultEditor, ['markdown', 'richtext'], true)) {
                $defaultEditor = 'markdown';
            }

            Setting::setValue('plg_pages_show_on_dashboard', !empty($_POST['show_on_dashboard']) ? '1' : '0');
            Setting::setValue('plg_pages_default_editor_mode', $defaultEditor);
            Setting::setValue('plg_pages_show_updated_at', !empty($_POST['show_updated_at']) ? '1' : '0');

            http_response_code(302);
            header('Location: /admin/pages?tab=settings&saved=1');
        });
    }

    /**
     * Validate and normalize submitted page form input.
     *
     * @param array<string, mixed>      $input
     * @param array<string, mixed>|null $existing
     * @return array{0: array<string, mixed>, 1: array<int, string>}
     */
    private static function validatePayload(array $input, ?array $existing): array
    {
        $title = trim((string) ($input['title'] ?? ''));
        $subtitle = trim((string) ($input['subtitle'] ?? ''));
        $rawSlug = trim((string) ($input['slug'] ?? ''));
        $rawFeaturedId = trim((string) ($input['featured_media_id'] ?? ''));
        $featuredMediaId = ($rawFeaturedId !== '' && ctype_digit($rawFeaturedId) && (int) $rawFeaturedId > 0)
            ? (int) $rawFeaturedId
            : null;
        $tagsCsv = Page::normalizeTags((string) ($input['tags'] ?? ''));
        $content = trim((string) ($input['content'] ?? ''));
        $format = trim((string) ($input['content_format'] ?? 'markdown'));
        $status = trim((string) ($input['status'] ?? 'draft'));
        $showInNav = !empty($input['show_in_nav']) ? 1 : 0;
        $rawParentId = trim((string) ($input['parent_id'] ?? ''));
        $parentId = ($rawParentId !== '' && ctype_digit($rawParentId) && (int) $rawParentId > 0)
            ? (int) $rawParentId
            : null;
        $navOrder = max(-999, min(999, (int) ($input['nav_order'] ?? 0)));

        if (!in_array($format, ['markdown', 'richtext'], true)) {
            $format = 'markdown';
        }
        if (!in_array($status, ['draft', 'published'], true)) {
            $status = 'draft';
        }

        $errors = [];

        if ($title === '') {
            $errors[] = 'Title is required.';
        } elseif (mb_strlen($title) > 255) {
            $errors[] = 'Title must be 255 characters or fewer.';
        }

        if ($subtitle !== '' && mb_strlen($subtitle) > 255) {
            $errors[] = 'Subtitle must be 255 characters or fewer.';
        }

        if ($featuredMediaId !== null && Media::find($featuredMediaId) === null) {
            $errors[] = 'Selected cover photo does not exist in Media Library.';
            $featuredMediaId = null;
        }

        $ignoreId = $existing !== null ? (int) $existing['id'] : null;
        if ($parentId !== null) {
            $blocked = $ignoreId !== null ? array_merge([$ignoreId], Page::descendantIds($ignoreId)) : [];
            if (in_array($parentId, $blocked, true) || Page::find($parentId) === null) {
                $errors[] = 'Selected parent page is invalid.';
                $parentId = null;
            }
        }

        if ($content === '') {
            $errors[] = 'Page content is required.';
        }

        $slugSource = $rawSlug !== '' ? $rawSlug : $title;
        $slug = $errors === []
            ? Page::uniqueSlug($slugSource !== '' ? $slugSource : 'page', $ignoreId)
            : $rawSlug;

        $publishedAt = $existing['published_at'] ?? null;
        if ($status === 'published' && ($publishedAt === null || $publishedAt === '')) {
            $publishedAt = date('Y-m-d H:i:s');
        }

        $data = [
            'title'             => $title,
            'slug'              => $slug,
            'subtitle'          => $subtitle !== '' ? $subtitle : null,
            'featured_media_id' => $featuredMediaId,
            'tags'              => $tagsCsv !== '' ? $tagsCsv : null,
            'content'           => $content,
            'content_format'    => $format,
            'status'            => $status,
            'show_in_nav'       => $showInNav,
            'parent_id'         => $parentId,
            'nav_order'         => $navOrder,
            'published_at'      => $publishedAt,
        ];

        return [$data, $errors];
    }

    /**
     * Apply serialized drag-and-drop page order tree if submitted.
     */
    private static function applySubmittedTree(mixed $rawJson, int $currentPageId): void
    {
        if (!is_string($rawJson) || trim($rawJson) === '') {
            return;
        }

        $decoded = json_decode($rawJson, true);
        if (is_array($decoded)) {
            Page::applyTreeOrder($decoded, $currentPageId);
        }
    }

    private static function requireAdmin(): bool
    {
        if (!Auth::check()) {
            http_response_code(302);
            header('Location: /admin/login');
            return false;
        }

        return true;
    }

    private static function notFoundAdmin(string $message): void
    {
        http_response_code(404);
        View::render('errors/404', [
            'title'     => 'Not Found',
            'activeNav' => 'pages',
            'message'   => $message,
        ], 'admin/layout', false);
    }
}
