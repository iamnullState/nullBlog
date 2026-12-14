<?php

declare(strict_types=1);

namespace Plugins\SeoAudit;

use App\Config\Database;
use App\Model\Post;
use App\Model\Setting;
use PDO;

class SeoAuditor
{
    /**
     * Load SEO Audit plugin settings with defaults.
     *
     * @return array<string, mixed>
     */
    public static function settings(): array
    {
        return [
            'show_on_dashboard'   => (Setting::getValue('plg_seo_audit_show_on_dashboard', '1') ?? '1') === '1',
            'auto_audit'          => (Setting::getValue('plg_seo_audit_auto_audit', '1') ?? '1') === '1',
            'min_title_len'       => max(1, (int) (Setting::getValue('plg_seo_audit_min_title_len', '15') ?? '15')),
            'max_title_len'       => max(10, (int) (Setting::getValue('plg_seo_audit_max_title_len', '65') ?? '65')),
            'max_sub_content_len' => max(20, (int) (Setting::getValue('plg_seo_audit_max_sub_content_len', '160') ?? '160')),
            'min_word_count'      => max(1, (int) (Setting::getValue('plg_seo_audit_min_word_count', '100') ?? '100')),
            'require_featured'    => (Setting::getValue('plg_seo_audit_require_featured', '1') ?? '1') === '1',
        ];
    }

    /**
     * Audit a single post and upsert its score into plg_seo_audits.
     *
     * @param array<string, mixed> $post
     */
    public static function auditPost(int $postId, array $post): void
    {
        $cfg = self::settings();
        $issues = [];
        $score = 100;

        $title = trim((string) ($post['title'] ?? ''));
        $titleLen = mb_strlen($title);
        if ($titleLen < $cfg['min_title_len'] || $titleLen > $cfg['max_title_len']) {
            $issues[] = "Title length ({$titleLen} chars) should be {$cfg['min_title_len']}-{$cfg['max_title_len']} characters.";
            $score -= 25;
        }

        $subContent = trim(strip_tags((string) ($post['sub_content'] ?? '')));
        if ($subContent === '') {
            $issues[] = 'Missing sub-content summary.';
            $score -= 25;
        } elseif (mb_strlen($subContent) > $cfg['max_sub_content_len']) {
            $issues[] = "Sub-content exceeds {$cfg['max_sub_content_len']} characters.";
            $score -= 10;
        }

        $words = str_word_count(strip_tags((string) ($post['content'] ?? '')));
        if ($words < $cfg['min_word_count']) {
            $issues[] = "Low word count ({$words} words; aim for {$cfg['min_word_count']}+).";
            $score -= 25;
        }

        if ($cfg['require_featured'] && empty($post['featured_media_id'])) {
            $issues[] = 'No featured image assigned.';
            $score -= 15;
        }

        $score = max(0, $score);
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO `plg_seo_audits` (`post_id`, `score`, `issues`, `audited_at`)
             VALUES (:post_id, :score, :issues, :audited_at)
             ON DUPLICATE KEY UPDATE `score` = VALUES(`score`), `issues` = VALUES(`issues`), `audited_at` = VALUES(`audited_at`)'
        );
        $stmt->execute([
            'post_id'    => $postId,
            'score'      => $score,
            'issues'     => $issues !== [] ? implode(' | ', $issues) : 'No issues found.',
            'audited_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Audit all posts in the database.
     */
    public static function auditAll(): int
    {
        $posts = Post::all('id', 'DESC', 200);
        foreach ($posts as $post) {
            self::auditPost((int) $post['id'], $post);
        }

        return count($posts);
    }

    /**
     * Fetch all audit rows joined with post titles.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allResults(): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->query(
            'SELECT a.`post_id`, p.`title`, p.`slug`, p.`status`, a.`score`, a.`issues`, a.`audited_at`
             FROM `plg_seo_audits` a
             INNER JOIN `posts` p ON p.`id` = a.`post_id`
             ORDER BY a.`audited_at` DESC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Summary stats for the Admin Dashboard widget.
     *
     * @return array{count: int, avg_score: int, needs_attention: int}
     */
    public static function dashboardSummary(): array
    {
        $pdo = Database::connection();
        $row = $pdo->query(
            'SELECT COUNT(*) AS cnt, COALESCE(ROUND(AVG(`score`)), 0) AS avg_score,
                    SUM(CASE WHEN `score` < 100 THEN 1 ELSE 0 END) AS needs_attention
             FROM `plg_seo_audits`'
        )->fetch(PDO::FETCH_ASSOC);

        return [
            'count'           => (int) ($row['cnt'] ?? 0),
            'avg_score'       => (int) ($row['avg_score'] ?? 0),
            'needs_attention' => (int) ($row['needs_attention'] ?? 0),
        ];
    }
}
