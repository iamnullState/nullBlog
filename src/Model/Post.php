<?php

declare(strict_types=1);

namespace App\Model;

use App\Core\Model;
use DateTimeImmutable;
use PDO;

class Post extends Model
{
    protected static string $table = 'posts';

    protected static array $fillable = [
        'user_id',
        'category_id',
        'featured_media_id',
        'title',
        'subject',
        'slug',
        'sub_content',
        'content',
        'content_format',
        'status',
        'is_pinned',
        'published_at',
    ];

    /**
     * Format a timestamp in 24-hour format (YYYY-MM-DD HH:MM:SS).
     */
    public static function formatTimestamp(?string $timestamp): string
    {
        if ($timestamp === null || trim($timestamp) === '') {
            return '';
        }

        try {
            return (new DateTimeImmutable($timestamp))->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return $timestamp;
        }
    }

    /**
     * Estimate reading time in minutes (minimum 1 min) from post content and sub-content.
     */
    public static function readingTimeMinutes(string $content, string $subContent = '', int $wordsPerMinute = 200): int
    {
        $combined = trim(strip_tags($subContent . ' ' . $content));
        if ($combined === '') {
            return 1;
        }

        // Strip common Markdown punctuation before counting words
        $plain = (string) preg_replace('/[`*_#>\[\]()~]+/', ' ', $combined);
        $words = preg_split('/\s+/u', trim($plain), -1, PREG_SPLIT_NO_EMPTY);
        $count = is_array($words) ? count($words) : 0;

        return max(1, (int) ceil($count / max(50, $wordsPerMinute)));
    }

    /**
     * Paginate posts for the Admin table with optional search and status ('draft' | 'published') filter.
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int, totalPages: int}
     */
    public static function paginateAdmin(
        int $page = 1,
        int $perPage = 25,
        string $search = '',
        ?string $status = null
    ): array {
        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));
        $search = trim($search);

        $pdo = self::pdo();
        $where = [];
        $params = [];

        if ($status !== null && in_array($status, ['draft', 'published'], true)) {
            $where[] = '`status` = :status';
            $params[':status'] = $status;
        }

        if ($search !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $where[] = '(`title` LIKE :q1 OR `subject` LIKE :q2 OR `slug` LIKE :q3)';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM `posts`{$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT * FROM `posts`{$whereSql} ORDER BY `is_pinned` DESC, `created_at` DESC LIMIT :limit OFFSET :offset";
        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        $items = self::attachRelationsBatch($rows);

        return [
            'items'      => $items,
            'total'      => $total,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    /**
     * Fetch the previous (older) and next (newer) published posts relative to a given post.
     *
     * @param array<string, mixed> $post
     * @return array{prev: ?array<string, mixed>, next: ?array<string, mixed>}
     */
    public static function adjacentPublished(array $post): array
    {
        $postId = (int) ($post['id'] ?? 0);
        $anchorDate = (string) ($post['published_at'] ?? $post['created_at'] ?? '');
        if ($postId <= 0 || $anchorDate === '') {
            return ['prev' => null, 'next' => null];
        }

        $pdo = self::pdo();

        $prevStmt = $pdo->prepare(
            "SELECT `id`, `title`, `slug`
             FROM `posts`
             WHERE `status` = 'published'
               AND (COALESCE(`published_at`, `created_at`) < :d1
                    OR (COALESCE(`published_at`, `created_at`) = :d2 AND `id` < :id))
             ORDER BY COALESCE(`published_at`, `created_at`) DESC, `id` DESC
             LIMIT 1"
        );
        $prevStmt->execute(['d1' => $anchorDate, 'd2' => $anchorDate, 'id' => $postId]);
        $prev = $prevStmt->fetch();

        $nextStmt = $pdo->prepare(
            "SELECT `id`, `title`, `slug`
             FROM `posts`
             WHERE `status` = 'published'
               AND (COALESCE(`published_at`, `created_at`) > :d1
                    OR (COALESCE(`published_at`, `created_at`) = :d2 AND `id` > :id))
             ORDER BY COALESCE(`published_at`, `created_at`) ASC, `id` ASC
             LIMIT 1"
        );
        $nextStmt->execute(['d1' => $anchorDate, 'd2' => $anchorDate, 'id' => $postId]);
        $next = $nextStmt->fetch();

        return [
            'prev' => is_array($prev) ? $prev : null,
            'next' => is_array($next) ? $next : null,
        ];
    }

    /**
     * Find a single post by its URL slug, with category, author, and tags attached.
     *
     * @return array<string, mixed>|null
     */
    public static function findBySlug(string $slug): ?array
    {
        $post = static::findBy('slug', $slug);

        return $post !== null ? self::attachRelations($post) : null;
    }

    /**
     * Paginate published posts with optional search, category, and tag filters.
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, perPage: int, totalPages: int}
     */
    public static function paginatePublished(
        int $page = 1,
        int $perPage = 10,
        string $search = '',
        ?string $categorySlug = null,
        ?string $tagSlug = null
    ): array {
        $page = max(1, $page);
        $perPage = min(50, max(1, $perPage));
        $search = trim($search);

        $pdo = self::pdo();
        $joins = [];
        $where = ["p.`status` = 'published'"];
        $params = [];

        if ($categorySlug !== null && $categorySlug !== '') {
            $joins[] = 'INNER JOIN `categories` c ON c.`id` = p.`category_id`';
            $where[] = 'c.`slug` = :cat_slug';
            $params[':cat_slug'] = $categorySlug;
        }

        if ($tagSlug !== null && $tagSlug !== '') {
            $joins[] = 'INNER JOIN `post_tags` pt ON pt.`post_id` = p.`id`';
            $joins[] = 'INNER JOIN `tags` t ON t.`id` = pt.`tag_id`';
            $where[] = 't.`slug` = :tag_slug';
            $params[':tag_slug'] = $tagSlug;
        }

        if ($search !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $where[] = '(p.`title` LIKE :q1 OR p.`subject` LIKE :q2 OR p.`sub_content` LIKE :q3 OR p.`content` LIKE :q4)';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }

        $joinSql = $joins !== [] ? ' ' . implode(' ', $joins) : '';
        $whereSql = implode(' AND ', $where);

        $countStmt = $pdo->prepare("SELECT COUNT(DISTINCT p.`id`) FROM `posts` p{$joinSql} WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT DISTINCT p.* FROM `posts` p{$joinSql} WHERE {$whereSql} ORDER BY p.`is_pinned` DESC, COALESCE(p.`published_at`, p.`created_at`) DESC LIMIT :limit OFFSET :offset";
        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        $items = self::attachRelationsBatch($rows);

        return [
            'items'      => $items,
            'total'      => $total,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    /**
     * Attach category, author username, tags, and 24-hour formatted timestamp to a post row.
     *
     * @param array<string, mixed> $post
     * @return array<string, mixed>
     */
    public static function attachRelations(array $post): array
    {
        $postId = (int) ($post['id'] ?? 0);

        $post['category'] = null;
        if (!empty($post['category_id'])) {
            $post['category'] = Category::find((int) $post['category_id']);
        }

        $post['featured_media'] = null;
        if (!empty($post['featured_media_id'])) {
            $post['featured_media'] = Media::find((int) $post['featured_media_id']);
        }

        $post['author'] = null;
        if (!empty($post['user_id'])) {
            $user = User::find((int) $post['user_id']);
            if ($user !== null) {
                $post['author'] = (string) $user['username'];
            }
        }

        $post['tags'] = $postId > 0 ? Tag::forPost($postId) : [];

        $rawDate = (string) ($post['published_at'] ?? $post['created_at'] ?? '');
        $post['timestamp_24h'] = self::formatTimestamp($rawDate);
        $post['reading_time_minutes'] = self::readingTimeMinutes(
            (string) ($post['content'] ?? ''),
            (string) ($post['sub_content'] ?? '')
        );

        return $post;
    }

    /**
     * Batch-hydrate relations (category, featured media, author, tags) for multiple posts
     * using constant-count IN() queries to avoid N+1 database round-trips.
     *
     * @param array<int, array<string, mixed>> $posts
     * @return array<int, array<string, mixed>>
     */
    public static function attachRelationsBatch(array $posts): array
    {
        if ($posts === []) {
            return [];
        }

        $pdo = self::pdo();
        $postIds = [];
        $categoryIds = [];
        $mediaIds = [];
        $userIds = [];

        foreach ($posts as $post) {
            $pid = (int) ($post['id'] ?? 0);
            if ($pid > 0) {
                $postIds[$pid] = $pid;
            }
            if (!empty($post['category_id'])) {
                $cid = (int) $post['category_id'];
                $categoryIds[$cid] = $cid;
            }
            if (!empty($post['featured_media_id'])) {
                $mid = (int) $post['featured_media_id'];
                $mediaIds[$mid] = $mid;
            }
            if (!empty($post['user_id'])) {
                $uid = (int) $post['user_id'];
                $userIds[$uid] = $uid;
            }
        }

        $categories = self::fetchMapByIds($pdo, 'categories', array_values($categoryIds));
        $media = self::fetchMapByIds($pdo, 'media', array_values($mediaIds));
        $users = self::fetchMapByIds($pdo, 'users', array_values($userIds));

        $tagsByPost = [];
        if ($postIds !== []) {
            $ids = array_values($postIds);
            $placeholders = implode(', ', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare(
                "SELECT pt.`post_id`, t.*
                 FROM `post_tags` pt
                 INNER JOIN `tags` t ON t.`id` = pt.`tag_id`
                 WHERE pt.`post_id` IN ({$placeholders})
                 ORDER BY t.`name` ASC"
            );
            foreach ($ids as $i => $id) {
                $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
            }
            $stmt->execute();

            foreach ($stmt->fetchAll() as $row) {
                $pid = (int) ($row['post_id'] ?? 0);
                unset($row['post_id']);
                $tagsByPost[$pid][] = $row;
            }
        }

        foreach ($posts as &$post) {
            $pid = (int) ($post['id'] ?? 0);
            $cid = !empty($post['category_id']) ? (int) $post['category_id'] : 0;
            $mid = !empty($post['featured_media_id']) ? (int) $post['featured_media_id'] : 0;
            $uid = !empty($post['user_id']) ? (int) $post['user_id'] : 0;

            $post['category'] = $cid > 0 ? ($categories[$cid] ?? null) : null;
            $post['featured_media'] = $mid > 0 ? ($media[$mid] ?? null) : null;
            $post['author'] = ($uid > 0 && isset($users[$uid]['username'])) ? (string) $users[$uid]['username'] : null;
            $post['tags'] = $tagsByPost[$pid] ?? [];

            $rawDate = (string) ($post['published_at'] ?? $post['created_at'] ?? '');
            $post['timestamp_24h'] = self::formatTimestamp($rawDate);
            $post['reading_time_minutes'] = self::readingTimeMinutes(
                (string) ($post['content'] ?? ''),
                (string) ($post['sub_content'] ?? '')
            );
        }
        unset($post);

        return $posts;
    }

    /**
     * @param array<int, int> $ids
     * @return array<int, array<string, mixed>>
     */
    private static function fetchMapByIds(PDO $pdo, string $table, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $quotedTable = self::quoteIdentifier($table);
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT * FROM {$quotedTable} WHERE `id` IN ({$placeholders})");
        foreach ($ids as $i => $id) {
            $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
        }
        $stmt->execute();

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['id']] = $row;
        }

        return $map;
    }
}
