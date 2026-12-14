<?php

declare(strict_types=1);

namespace Plugins\Pages;

use App\Config\Database;
use App\Core\Model;
use App\Model\Media;
use App\Model\Setting;
use PDO;

class Page extends Model
{
    private static bool $schemaChecked = false;

    protected static string $table = 'plg_pages_items';

    protected static array $fillable = [
        'title',
        'slug',
        'subtitle',
        'featured_media_id',
        'tags',
        'content',
        'content_format',
        'status',
        'show_in_nav',
        'parent_id',
        'nav_order',
        'published_at',
    ];

    /**
     * Safely upgrade existing plg_pages_items tables with new columns when needed.
     */
    public static function ensureSchema(): void
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        try {
            $pdo = Database::connection();
            $stmt = $pdo->query('SHOW COLUMNS FROM `plg_pages_items`');
            if (!$stmt) {
                return;
            }
            $columns = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');

            if (!in_array('featured_media_id', $columns, true)) {
                $pdo->exec('ALTER TABLE `plg_pages_items` ADD COLUMN `featured_media_id` INT UNSIGNED NULL AFTER `subtitle`');
            }
            if (!in_array('tags', $columns, true)) {
                $pdo->exec('ALTER TABLE `plg_pages_items` ADD COLUMN `tags` TEXT NULL AFTER `featured_media_id`');
            }
            if (!in_array('parent_id', $columns, true)) {
                $pdo->exec('ALTER TABLE `plg_pages_items` ADD COLUMN `parent_id` INT UNSIGNED NULL AFTER `show_in_nav`');
                $pdo->exec('ALTER TABLE `plg_pages_items` ADD INDEX `idx_plg_pages_parent` (`parent_id`)');
            }
        } catch (\Throwable) {
            // Table may not exist yet before install
        }
    }

    /**
     * Normalize comma-separated tags into a deduplicated CSV string.
     */
    public static function normalizeTags(string $raw): string
    {
        $parts = explode(',', $raw);
        $seen = [];
        $clean = [];

        foreach ($parts as $part) {
            $name = trim($part);
            if ($name === '') {
                continue;
            }
            if (mb_strlen($name) > 64) {
                $name = mb_substr($name, 0, 64);
            }
            $key = mb_strtolower($name);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $clean[] = $name;
        }

        return implode(', ', $clean);
    }

    /**
     * Parse stored CSV tags into badge items.
     *
     * @return array<int, array{name: string, slug: string}>
     */
    public static function parseTags(string $csv): array
    {
        $normalized = self::normalizeTags($csv);
        if ($normalized === '') {
            return [];
        }

        $items = [];
        foreach (explode(', ', $normalized) as $name) {
            $items[] = [
                'name' => $name,
                'slug' => self::slugify($name),
            ];
        }

        return $items;
    }

    /**
     * Attach featured_media and parsed tags to a page row.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public static function hydrate(array $row): array
    {
        $mediaId = isset($row['featured_media_id']) && $row['featured_media_id'] !== null && $row['featured_media_id'] !== ''
            ? (int) $row['featured_media_id']
            : null;
        $row['featured_media'] = ($mediaId !== null && $mediaId > 0) ? Media::find($mediaId) : null;

        $tagsCsv = self::normalizeTags((string) ($row['tags'] ?? ''));
        $row['tags_csv'] = $tagsCsv;
        $row['tags_list'] = self::parseTags($tagsCsv);

        return $row;
    }

    /**
     * Find a page by ID with hydrated featured_media and tags.
     */
    public static function findHydrated(int $id): ?array
    {
        self::ensureSchema();
        $row = self::find($id);
        return $row !== null ? self::hydrate($row) : null;
    }

    /**
     * Plugin settings with defaults.
     *
     * @return array{
     *     show_on_dashboard: bool,
     *     default_editor_mode: string,
     *     show_updated_at: bool
     * }
     */
    public static function settings(): array
    {
        $siteEditor = Setting::getValue('editor_mode', 'markdown') === 'richtext' ? 'richtext' : 'markdown';
        $defaultEditor = Setting::getValue('plg_pages_default_editor_mode', $siteEditor);
        if (!in_array($defaultEditor, ['markdown', 'richtext'], true)) {
            $defaultEditor = $siteEditor;
        }

        return [
            'show_on_dashboard'   => (Setting::getValue('plg_pages_show_on_dashboard', '1') ?? '1') === '1',
            'default_editor_mode' => $defaultEditor,
            'show_updated_at'     => (Setting::getValue('plg_pages_show_updated_at', '1') ?? '1') === '1',
        ];
    }

    /**
     * Find a page by its URL slug.
     */
    public static function findBySlug(string $slug): ?array
    {
        self::ensureSchema();
        $slug = trim($slug);
        if ($slug === '' || !preg_match('/^[a-z0-9-]+$/', $slug)) {
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM `plg_pages_items` WHERE `slug` = :slug LIMIT 1');
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? self::hydrate($row) : null;
    }

    /**
     * List all pages for Admin with optional search & status filtering.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allAdmin(string $search = '', string $status = ''): array
    {
        self::ensureSchema();
        $pdo = Database::connection();
        $where = [];
        $params = [];

        $search = trim($search);
        if ($search !== '') {
            $where[] = '(`title` LIKE :q_title OR `slug` LIKE :q_slug OR `subtitle` LIKE :q_sub)';
            $like = '%' . $search . '%';
            $params[':q_title'] = $like;
            $params[':q_slug'] = $like;
            $params[':q_sub'] = $like;
        }

        if (in_array($status, ['draft', 'published'], true)) {
            $where[] = '`status` = :status';
            $params[':status'] = $status;
        }

        $sql = 'SELECT * FROM `plg_pages_items`';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY `nav_order` ASC, `title` ASC, `id` ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        if ($where === []) {
            return self::flattenTree($rows);
        }

        foreach ($rows as &$r) {
            $r['depth'] = 0;
        }
        unset($r);

        return $rows;
    }

    /**
     * Published pages marked to appear in the public navigation bar, as a nested tree.
     *
     * @return array<int, array{href: string, label: string, children: array<int, mixed>}>
     */
    public static function publishedNavTree(): array
    {
        self::ensureSchema();
        $pdo = Database::connection();
        $stmt = $pdo->query(
            "SELECT `id`, `title`, `slug`, `parent_id`, `nav_order` FROM `plg_pages_items`
             WHERE `status` = 'published' AND `show_in_nav` = 1
             ORDER BY `nav_order` ASC, `title` ASC, `id` ASC"
        );
        $rows = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

        $byId = [];
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
        }

        $childrenMap = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $pid = isset($row['parent_id']) && $row['parent_id'] !== null && $row['parent_id'] !== ''
                ? (int) $row['parent_id']
                : 0;
            if ($pid <= 0 || $pid === $id || !isset($byId[$pid])) {
                $pid = 0;
            }
            $childrenMap[$pid][] = $row;
        }

        $visited = [];
        $build = static function (int $parentId) use (&$build, &$childrenMap, &$visited): array {
            $branch = [];
            foreach ($childrenMap[$parentId] ?? [] as $row) {
                $id = (int) $row['id'];
                if (isset($visited[$id])) {
                    continue;
                }
                $visited[$id] = true;
                $branch[] = [
                    'href'     => '/p/' . rawurlencode((string) $row['slug']),
                    'label'    => (string) $row['title'],
                    'children' => $build($id),
                ];
            }
            return $branch;
        };

        return $build(0);
    }

    /**
     * Published pages marked to appear in the public navigation bar, ordered hierarchically.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function publishedForNav(): array
    {
        self::ensureSchema();
        $pdo = Database::connection();
        $stmt = $pdo->query(
            "SELECT `id`, `title`, `slug`, `parent_id`, `nav_order` FROM `plg_pages_items`
             WHERE `status` = 'published' AND `show_in_nav` = 1
             ORDER BY `nav_order` ASC, `title` ASC, `id` ASC"
        );
        $rows = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

        return self::flattenTree($rows);
    }

    /**
     * All pages flattened in hierarchical parent -> child order with depth metadata.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allTree(): array
    {
        self::ensureSchema();
        $pdo = Database::connection();
        $stmt = $pdo->query(
            'SELECT `id`, `title`, `slug`, `status`, `show_in_nav`, `parent_id`, `nav_order`, `content_format`, `updated_at`
             FROM `plg_pages_items`
             ORDER BY `nav_order` ASC, `title` ASC, `id` ASC'
        );
        $rows = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

        return self::flattenTree($rows);
    }

    /**
     * Flatten a flat list of page rows into depth-first parent -> child order.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    public static function flattenTree(array $rows): array
    {
        $byId = [];
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
        }

        $children = [];
        foreach ($rows as $row) {
            $pid = isset($row['parent_id']) && $row['parent_id'] !== null && $row['parent_id'] !== ''
                ? (int) $row['parent_id']
                : 0;
            // Treat orphan or self-referencing parent_id as top-level root
            if ($pid <= 0 || $pid === (int) $row['id'] || !isset($byId[$pid])) {
                $pid = 0;
            }
            $children[$pid][] = $row;
        }

        $result = [];
        $visited = [];

        $walk = static function (int $parentId, int $depth) use (&$walk, &$children, &$result, &$visited): void {
            foreach ($children[$parentId] ?? [] as $node) {
                $id = (int) $node['id'];
                if (isset($visited[$id])) {
                    continue;
                }
                $visited[$id] = true;
                $node['depth'] = $depth;
                $result[] = $node;
                $walk($id, $depth + 1);
            }
        };

        $walk(0, 0);

        // Append any nodes stuck in a corrupted cycle as top-level items
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            if (!isset($visited[$id])) {
                $row['depth'] = 0;
                $result[] = $row;
            }
        }

        return $result;
    }

    /**
     * Return IDs of all descendants of a page (to prevent parenting cycles).
     *
     * @return array<int, int>
     */
    public static function descendantIds(int $pageId): array
    {
        if ($pageId <= 0) {
            return [];
        }

        self::ensureSchema();
        $pdo = Database::connection();
        $stmt = $pdo->query('SELECT `id`, `parent_id` FROM `plg_pages_items`');
        $rows = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

        $children = [];
        foreach ($rows as $r) {
            $pid = isset($r['parent_id']) && $r['parent_id'] !== null ? (int) $r['parent_id'] : 0;
            if ($pid > 0) {
                $children[$pid][] = (int) $r['id'];
            }
        }

        $descendants = [];
        $stack = $children[$pageId] ?? [];
        while ($stack !== []) {
            $curr = array_pop($stack);
            if (in_array($curr, $descendants, true)) {
                continue;
            }
            $descendants[] = $curr;
            foreach ($children[$curr] ?? [] as $childId) {
                $stack[] = $childId;
            }
        }

        return $descendants;
    }

    /**
     * Return ordered ancestor chain from root parent down to immediate parent for breadcrumbs.
     *
     * @param array<string, mixed> $page
     * @return array<int, array{id: int, title: string, slug: string}>
     */
    public static function ancestors(array $page): array
    {
        self::ensureSchema();
        $chain = [];
        $seen = [(int) ($page['id'] ?? 0) => true];
        $parentId = isset($page['parent_id']) && $page['parent_id'] !== null ? (int) $page['parent_id'] : 0;

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT `id`, `title`, `slug`, `parent_id`, `status` FROM `plg_pages_items` WHERE `id` = :id LIMIT 1');

        while ($parentId > 0 && !isset($seen[$parentId]) && count($chain) < 10) {
            $seen[$parentId] = true;
            $stmt->execute([':id' => $parentId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row === false) {
                break;
            }
            $chain[] = [
                'id'     => (int) $row['id'],
                'title'  => (string) $row['title'],
                'slug'   => (string) $row['slug'],
                'status' => (string) ($row['status'] ?? 'draft'),
            ];
            $parentId = isset($row['parent_id']) && $row['parent_id'] !== null ? (int) $row['parent_id'] : 0;
        }

        return array_reverse($chain);
    }

    /**
     * Batch-save parent_id and nav_order for existing pages from the drag-and-drop editor.
     *
     * @param array<int, array<string, mixed>> $entries
     */
    public static function applyTreeOrder(array $entries, ?int $newPageId = null): void
    {
        self::ensureSchema();
        if ($entries === []) {
            return;
        }

        $pdo = Database::connection();
        $stmt = $pdo->query('SELECT `id` FROM `plg_pages_items`');
        $validIds = array_flip(array_map('intval', $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : []));

        // Resolve "new" placeholder ID if provided
        $resolved = [];
        foreach ($entries as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }
            $rawId = $item['id'] ?? null;
            $id = ($rawId === 'new' && $newPageId !== null) ? $newPageId : (int) $rawId;
            if ($id <= 0 || !isset($validIds[$id])) {
                continue;
            }

            $rawParent = $item['parent_id'] ?? null;
            if ($rawParent === 'new' && $newPageId !== null) {
                $parentId = $newPageId;
            } elseif ($rawParent === null || $rawParent === '' || (int) $rawParent <= 0) {
                $parentId = null;
            } else {
                $parentId = (int) $rawParent;
            }

            if ($parentId !== null && ($parentId === $id || !isset($validIds[$parentId]))) {
                $parentId = null;
            }

            $resolved[$id] = [
                'parent_id' => $parentId,
                'nav_order' => $idx + 1,
            ];
        }

        // Break any cycles defensively before persisting
        foreach ($resolved as $id => &$info) {
            $cursor = $info['parent_id'];
            $hops = 0;
            while ($cursor !== null && $hops < 20) {
                if ($cursor === $id) {
                    $info['parent_id'] = null;
                    break;
                }
                $cursor = $resolved[$cursor]['parent_id'] ?? null;
                $hops++;
            }
        }
        unset($info);

        $update = $pdo->prepare('UPDATE `plg_pages_items` SET `parent_id` = :parent_id, `nav_order` = :nav_order WHERE `id` = :id');
        foreach ($resolved as $id => $info) {
            $update->execute([
                ':parent_id' => $info['parent_id'],
                ':nav_order' => $info['nav_order'],
                ':id'        => $id,
            ]);
        }
    }

    /**
     * Summary counts for Admin Dashboard widget.
     *
     * @return array{total: int, published: int, draft: int, in_nav: int}
     */
    public static function stats(): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->query(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN `status` = 'published' THEN 1 ELSE 0 END) AS published,
                SUM(CASE WHEN `status` = 'draft' THEN 1 ELSE 0 END) AS draft,
                SUM(CASE WHEN `status` = 'published' AND `show_in_nav` = 1 THEN 1 ELSE 0 END) AS in_nav
             FROM `plg_pages_items`"
        );
        $row = $stmt ? ($stmt->fetch(PDO::FETCH_ASSOC) ?: []) : [];

        return [
            'total'     => (int) ($row['total'] ?? 0),
            'published' => (int) ($row['published'] ?? 0),
            'draft'     => (int) ($row['draft'] ?? 0),
            'in_nav'    => (int) ($row['in_nav'] ?? 0),
        ];
    }

    /**
     * Convert text into a clean lowercase URL slug.
     */
    public static function slugify(string $text): string
    {
        $slug = strtolower(trim($text));
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');

        if (strlen($slug) > 120) {
            $slug = rtrim(substr($slug, 0, 120), '-');
        }

        return $slug !== '' ? $slug : 'page';
    }

    /**
     * Ensure a slug is unique in plg_pages_items.
     */
    public static function uniqueSlug(string $raw, ?int $ignoreId = null): string
    {
        $base = self::slugify($raw);
        $candidate = $base;
        $suffix = 2;

        $pdo = Database::connection();

        while (true) {
            if ($ignoreId !== null) {
                $stmt = $pdo->prepare('SELECT `id` FROM `plg_pages_items` WHERE `slug` = :slug AND `id` != :id LIMIT 1');
                $stmt->execute([':slug' => $candidate, ':id' => $ignoreId]);
            } else {
                $stmt = $pdo->prepare('SELECT `id` FROM `plg_pages_items` WHERE `slug` = :slug LIMIT 1');
                $stmt->execute([':slug' => $candidate]);
            }

            if ($stmt->fetchColumn() === false) {
                return $candidate;
            }

            $candidate = $base . '-' . $suffix;
            $suffix++;
        }
    }
}
