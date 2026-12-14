<?php

declare(strict_types=1);

namespace App\Model;

use App\Core\Model;
use PDO;

class Media extends Model
{
    protected static string $table = 'media';

    protected static array $fillable = [
        'user_id',
        'filename',
        'relative_path',
        'mime_type',
        'file_size',
        'width',
        'height',
        'alt_text',
    ];

    /**
     * Fetch all media items attached to a post.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forPost(int $postId): array
    {
        $stmt = self::pdo()->prepare(
            'SELECT m.* FROM `media` m
             INNER JOIN `post_media` pm ON pm.`media_id` = m.`id`
             WHERE pm.`post_id` = :post_id
             ORDER BY m.`created_at` DESC'
        );
        $stmt->execute(['post_id' => $postId]);

        return $stmt->fetchAll();
    }

    /**
     * Replace the media attachments for a post inside a transaction.
     *
     * @param array<int, int> $mediaIds
     */
    public static function syncForPost(int $postId, array $mediaIds): void
    {
        $pdo = self::pdo();
        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $mediaIds),
            static fn(int $id): bool => $id > 0
        )));

        $pdo->beginTransaction();
        try {
            $del = $pdo->prepare('DELETE FROM `post_media` WHERE `post_id` = :post_id');
            $del->execute(['post_id' => $postId]);

            if ($cleanIds !== []) {
                $ins = $pdo->prepare(
                    'INSERT IGNORE INTO `post_media` (`post_id`, `media_id`) VALUES (:post_id, :media_id)'
                );
                foreach ($cleanIds as $mediaId) {
                    $ins->bindValue(':post_id', $postId, PDO::PARAM_INT);
                    $ins->bindValue(':media_id', $mediaId, PDO::PARAM_INT);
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
