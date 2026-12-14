<?php

declare(strict_types=1);

namespace App\Model;

use App\Core\Model;
use PDO;

class Tag extends Model
{
    protected static string $table = 'tags';

    protected static array $fillable = [
        'name',
        'slug',
    ];

    /**
     * Find a tag by its URL slug.
     *
     * @return array<string, mixed>|null
     */
    public static function findBySlug(string $slug): ?array
    {
        return static::findBy('slug', $slug);
    }

    /**
     * Fetch all tags attached to a post.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forPost(int $postId): array
    {
        $stmt = self::pdo()->prepare(
            'SELECT t.* FROM `tags` t
             INNER JOIN `post_tags` pt ON pt.`tag_id` = t.`id`
             WHERE pt.`post_id` = :post_id
             ORDER BY t.`name` ASC'
        );
        $stmt->execute(['post_id' => $postId]);

        return $stmt->fetchAll();
    }

    /**
     * Fetch the most commonly used tags across posts, ordered by usage frequency.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function mostUsed(int $limit = 15): array
    {
        $limit = min(50, max(1, $limit));

        $stmt = self::pdo()->prepare(
            'SELECT t.`id`, t.`name`, t.`slug`, COUNT(pt.`post_id`) AS `usage_count`
             FROM `tags` t
             LEFT JOIN `post_tags` pt ON pt.`tag_id` = t.`id`
             GROUP BY t.`id`, t.`name`, t.`slug`
             ORDER BY `usage_count` DESC, t.`name` ASC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Delete orphan tags that are no longer attached to any post.
     */
    public static function pruneUnused(): int
    {
        $stmt = self::pdo()->prepare(
            'DELETE t FROM `tags` t
             LEFT JOIN `post_tags` pt ON pt.`tag_id` = t.`id`
             WHERE pt.`post_id` IS NULL'
        );
        $stmt->execute();

        return $stmt->rowCount();
    }

    /**
     * Replace the tag assignments for a post inside a transaction.
     *
     * @param array<int, int> $tagIds
     */
    public static function syncForPost(int $postId, array $tagIds): void
    {
        $pdo = self::pdo();
        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $tagIds),
            static fn(int $id): bool => $id > 0
        )));

        $pdo->beginTransaction();
        try {
            $del = $pdo->prepare('DELETE FROM `post_tags` WHERE `post_id` = :post_id');
            $del->execute(['post_id' => $postId]);

            if ($cleanIds !== []) {
                $ins = $pdo->prepare(
                    'INSERT IGNORE INTO `post_tags` (`post_id`, `tag_id`) VALUES (:post_id, :tag_id)'
                );
                foreach ($cleanIds as $tagId) {
                    $ins->bindValue(':post_id', $postId, PDO::PARAM_INT);
                    $ins->bindValue(':tag_id', $tagId, PDO::PARAM_INT);
                    $ins->execute();
                }
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
