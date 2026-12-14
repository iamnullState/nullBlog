<?php

declare(strict_types=1);

namespace Plugins\SeoAudit;

use App\Core\Auth;
use App\Core\Hooks;
use App\Core\PluginInterface;
use App\Core\Router;
use App\Core\Security;
use App\Core\View;
use App\Model\Setting;
use PDO;

class SeoAuditPlugin implements PluginInterface
{
    public function install(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS `plg_seo_audits` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `post_id` INT UNSIGNED NOT NULL UNIQUE,
                `score` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `issues` TEXT NULL,
                `audited_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT `fk_plg_seo_post` FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function uninstall(PDO $pdo): void
    {
        $pdo->exec('DROP TABLE IF EXISTS `plg_seo_audits`');
        $stmt = $pdo->prepare("DELETE FROM `settings` WHERE `setting_key` LIKE 'plg_seo_audit_%'");
        $stmt->execute();
    }

    public function boot(Router $router): void
    {
        // Add SEO Audit link to static Admin sidebar
        Hooks::addFilter('admin.nav', static function (array $items): array {
            $items[] = [
                'key'   => 'seo-audit',
                'href'  => '/admin/seo-audit',
                'label' => 'SEO Audit',
            ];
            return $items;
        });

        // Register Admin Dashboard widget when enabled in plugin settings
        Hooks::addFilter('admin.dashboard.widgets', static function (array $widgets): array {
            $cfg = SeoAuditor::settings();
            if (!$cfg['show_on_dashboard']) {
                return $widgets;
            }

            try {
                $stats = SeoAuditor::dashboardSummary();
                $summary = $stats['count'] > 0
                    ? "Average SEO score: {$stats['avg_score']} / 100 across {$stats['count']} audited post(s)."
                    : 'No posts audited yet.';
                $meta = $stats['needs_attention'] > 0
                    ? "{$stats['needs_attention']} post(s) have SEO recommendations."
                    : ($stats['count'] > 0 ? 'All audited posts scored 100 / 100.' : '');
            } catch (\Throwable) {
                $summary = 'SEO audit data unavailable.';
                $meta = '';
            }

            $widgets[] = [
                'title'   => 'SEO Audit',
                'summary' => $summary,
                'meta'    => $meta,
                'actions' => [
                    ['label' => 'View SEO Audit', 'href' => '/admin/seo-audit', 'primary' => true],
                    ['label' => 'Settings', 'href' => '/admin/seo-audit?tab=settings'],
                ],
            ];

            return $widgets;
        });

        // Output SEO & Open Graph meta tags on single post pages
        Hooks::addAction('frontend.head', static function (array $ctx = []): void {
            $post = $ctx['post'] ?? null;
            if (!is_array($post) || empty($post['title'])) {
                return;
            }

            $title = trim((string) $post['title']);
            $rawDesc = trim(strip_tags((string) ($post['sub_content'] ?? $post['content'] ?? '')));
            $desc = mb_strlen($rawDesc) > 160 ? mb_substr($rawDesc, 0, 157) . '...' : $rawDesc;

            if ($desc !== '') {
                echo '<meta name="description" content="' . View::e($desc) . '">' . "\n";
                echo '<meta property="og:description" content="' . View::e($desc) . '">' . "\n";
            }
            echo '<meta property="og:title" content="' . View::e($title) . '">' . "\n";
            echo '<meta property="og:type" content="article">' . "\n";

            if (!empty($post['featured_media']['relative_path'])) {
                $scheme = Security::isHttps() ? 'https' : 'http';
                $host = preg_replace('/[^a-zA-Z0-9.\-:]/', '', trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'))) ?: 'localhost';
                $imgPath = (string) $post['featured_media']['relative_path'];
                $imgUrl = str_starts_with($imgPath, 'http') ? $imgPath : ($scheme . '://' . $host . $imgPath);
                echo '<meta property="og:image" content="' . View::e($imgUrl) . '">' . "\n";
            }
        });

        // Automatically audit posts when created or updated (if enabled in plugin settings)
        Hooks::addAction('post.saved', static function (int $postId, array $data): void {
            $cfg = SeoAuditor::settings();
            if ($cfg['auto_audit']) {
                SeoAuditor::auditPost($postId, $data);
            }
        });

        // Register protected Admin view (with Audit Results + Settings tabs)
        $router->get('/admin/seo-audit', static function (): void {
            if (!Auth::check()) {
                http_response_code(302);
                header('Location: /admin/login');
                return;
            }

            $rawTab = trim((string) ($_GET['tab'] ?? 'audit'));
            $activeTab = in_array($rawTab, ['audit', 'settings'], true) ? $rawTab : 'audit';

            View::renderPlugin('seo-audit', 'admin/index', [
                'title'      => 'SEO Audit',
                'activeNav'  => 'seo-audit',
                'activeTab'  => $activeTab,
                'results'    => SeoAuditor::allResults(),
                'pluginCfg'  => SeoAuditor::settings(),
                'audited'    => isset($_GET['audited']),
                'saved'      => isset($_GET['saved']),
            ], 'admin/layout', false);
        });

        $router->post('/admin/seo-audit/run', static function (): void {
            if (!Auth::check()) {
                http_response_code(302);
                header('Location: /admin/login');
                return;
            }

            SeoAuditor::auditAll();
            http_response_code(302);
            header('Location: /admin/seo-audit?tab=audit&audited=1');
        });

        $router->post('/admin/seo-audit/settings', static function (): void {
            if (!Auth::check()) {
                http_response_code(302);
                header('Location: /admin/login');
                return;
            }

            $minTitle = max(1, min(200, (int) ($_POST['min_title_len'] ?? 15)));
            $maxTitle = max($minTitle, min(255, (int) ($_POST['max_title_len'] ?? 65)));
            $maxSub = max(20, min(1000, (int) ($_POST['max_sub_content_len'] ?? 160)));
            $minWords = max(1, min(10000, (int) ($_POST['min_word_count'] ?? 100)));

            Setting::setValue('plg_seo_audit_show_on_dashboard', !empty($_POST['show_on_dashboard']) ? '1' : '0');
            Setting::setValue('plg_seo_audit_auto_audit', !empty($_POST['auto_audit']) ? '1' : '0');
            Setting::setValue('plg_seo_audit_min_title_len', (string) $minTitle);
            Setting::setValue('plg_seo_audit_max_title_len', (string) $maxTitle);
            Setting::setValue('plg_seo_audit_max_sub_content_len', (string) $maxSub);
            Setting::setValue('plg_seo_audit_min_word_count', (string) $minWords);
            Setting::setValue('plg_seo_audit_require_featured', !empty($_POST['require_featured']) ? '1' : '0');

            http_response_code(302);
            header('Location: /admin/seo-audit?tab=settings&saved=1');
        });
    }
}
