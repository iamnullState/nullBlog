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

        $sql = "SELECT DISTINCT p.* FROM `posts` p{$joinSql} WHERE {$whereSql} ORDER BY COALESCE(p.`published_at`, p.`created_at`) DESC LIMIT :limit OFFSET :offset";
        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        $items = array_map(static fn(array $row): array => self::attachRelations($row), $rows);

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

        return $post;
    }
}
