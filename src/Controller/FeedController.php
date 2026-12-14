<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\ContentRenderer;
use App\Core\Controller;
use App\Core\Security;
use App\Model\Post;
use App\Model\Setting;
use DateTimeImmutable;
use Throwable;

class FeedController extends Controller
{
    /**
     * Render an RSS 2.0 XML feed of the latest published blog posts (/feed.xml).
     */
    public function rss(): void
    {
        $site = Setting::site();
        $baseUrl = self::baseUrl();
        $siteName = (string) ($site['site_name'] ?? 'nullBlog');
        $tagline = (string) ($site['site_tagline'] ?? '');
        $posts = [];

        try {
            $result = Post::paginatePublished(1, 20);
            $posts = $result['items'];
        } catch (Throwable $e) {
            Security::logError('FeedController::rss failed: ' . $e->getMessage());
        }

        header('Content-Type: application/rss+xml; charset=utf-8');

        $out = [];
        $out[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $out[] = '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">';
        $out[] = '  <channel>';
        $out[] = '    <title>' . self::xml($siteName) . '</title>';
        $out[] = '    <link>' . self::xml($baseUrl . '/') . '</link>';
        $out[] = '    <description>' . self::xml($tagline) . '</description>';
        $out[] = '    <atom:link href="' . self::xml($baseUrl . '/feed.xml') . '" rel="self" type="application/rss+xml"/>';

        foreach ($posts as $post) {
            $slug = (string) ($post['slug'] ?? '');
            if ($slug === '') {
                continue;
            }
            $link = $baseUrl . '/posts/' . rawurlencode($slug);
            $title = (string) ($post['title'] ?? 'Untitled');
            $rawDesc = trim(strip_tags((string) ($post['sub_content'] ?? $post['content'] ?? '')));
            $desc = mb_strlen($rawDesc) > 280 ? mb_substr($rawDesc, 0, 277) . '...' : $rawDesc;
            $rawDate = (string) ($post['published_at'] ?? $post['created_at'] ?? '');
            $pubDate = self::rfc2822($rawDate);

            $out[] = '    <item>';
            $out[] = '      <title>' . self::xml($title) . '</title>';
            $out[] = '      <link>' . self::xml($link) . '</link>';
            $out[] = '      <guid isPermaLink="true">' . self::xml($link) . '</guid>';
            if ($pubDate !== '') {
                $out[] = '      <pubDate>' . self::xml($pubDate) . '</pubDate>';
            }
            if ($desc !== '') {
                $out[] = '      <description>' . self::xml($desc) . '</description>';
            }
            $out[] = '    </item>';
        }

        $out[] = '  </channel>';
        $out[] = '</rss>';

        echo implode("\n", $out) . "\n";
    }

    /**
     * Render a JSON Feed 1.1 document of the latest published posts (/feed.json).
     */
    public function jsonFeed(): void
    {
        $site = Setting::site();
        $baseUrl = self::baseUrl();
        $siteName = (string) ($site['site_name'] ?? 'nullBlog');
        $tagline = (string) ($site['site_tagline'] ?? '');
        $posts = [];

        try {
            $result = Post::paginatePublished(1, 20);
            $posts = $result['items'];
        } catch (Throwable $e) {
            Security::logError('FeedController::jsonFeed failed: ' . $e->getMessage());
        }

        $items = [];
        foreach ($posts as $post) {
            $slug = (string) ($post['slug'] ?? '');
            if ($slug === '') {
                continue;
            }

            $url = $baseUrl . '/posts/' . rawurlencode($slug);
            $format = (string) ($post['content_format'] ?? 'markdown');
            $contentHtml = ContentRenderer::render((string) ($post['content'] ?? ''), $format, ['post' => $post, 'field' => 'content']);
            $summary = trim(strip_tags((string) ($post['sub_content'] ?? '')));
            $rawDate = (string) ($post['published_at'] ?? $post['created_at'] ?? '');
            $isoDate = self::isoDateTime($rawDate);

            $item = [
                'id'           => $url,
                'url'          => $url,
                'title'        => (string) ($post['title'] ?? 'Untitled'),
                'content_html' => $contentHtml,
            ];

            if ($summary !== '') {
                $item['summary'] = $summary;
            }
            if ($isoDate !== '') {
                $item['date_published'] = $isoDate;
            }
            if (!empty($post['author'])) {
                $item['authors'] = [['name' => (string) $post['author']]];
            }
            if (!empty($post['featured_media']['relative_path'])) {
                $item['image'] = $baseUrl . (string) $post['featured_media']['relative_path'];
            }
            if (!empty($post['tags']) && is_array($post['tags'])) {
                $item['tags'] = array_values(array_filter(array_map(
                    static fn(array $t): string => (string) ($t['name'] ?? ''),
                    $post['tags']
                )));
            }

            $items[] = $item;
        }

        header('Content-Type: application/feed+json; charset=utf-8');
        echo json_encode([
            'version'       => 'https://jsonfeed.org/version/1.1',
            'title'         => $siteName,
            'home_page_url' => $baseUrl . '/',
            'feed_url'      => $baseUrl . '/feed.json',
            'description'   => $tagline,
            'items'         => $items,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
    }

    /**
     * Render a standard XML sitemap of public pages and published posts (/sitemap.xml).
     */
    public function sitemap(): void
    {
        $baseUrl = self::baseUrl();
        $posts = [];

        try {
            $result = Post::paginatePublished(1, 50);
            $posts = $result['items'];
        } catch (Throwable $e) {
            Security::logError('FeedController::sitemap failed: ' . $e->getMessage());
        }

        header('Content-Type: application/xml; charset=utf-8');

        $out = [];
        $out[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $out[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach (['/', '/posts', '/about', '/policies'] as $staticPath) {
            $out[] = '  <url>';
            $out[] = '    <loc>' . self::xml($baseUrl . $staticPath) . '</loc>';
            $out[] = '  </url>';
        }

        foreach ($posts as $post) {
            $slug = (string) ($post['slug'] ?? '');
            if ($slug === '') {
                continue;
            }
            $lastmod = self::isoDate((string) ($post['updated_at'] ?? $post['published_at'] ?? $post['created_at'] ?? ''));

            $out[] = '  <url>';
            $out[] = '    <loc>' . self::xml($baseUrl . '/posts/' . rawurlencode($slug)) . '</loc>';
            if ($lastmod !== '') {
                $out[] = '    <lastmod>' . self::xml($lastmod) . '</lastmod>';
            }
            $out[] = '  </url>';
        }

        $out[] = '</urlset>';

        echo implode("\n", $out) . "\n";
    }

    /**
     * Serve dynamic robots.txt pointing crawlers to /sitemap.xml (/robots.txt).
     */
    public function robots(): void
    {
        $baseUrl = self::baseUrl();
        header('Content-Type: text/plain; charset=utf-8');

        echo implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin/',
            'Disallow: /install',
            'Sitemap: ' . $baseUrl . '/sitemap.xml',
            '',
        ]);
    }

    private static function baseUrl(): string
    {
        $scheme = Security::isHttps() ? 'https' : 'http';
        $rawHost = trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $host = preg_replace('/[^a-zA-Z0-9.\-:]/', '', $rawHost) ?: 'localhost';

        return $scheme . '://' . $host;
    }

    private static function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function rfc2822(string $date): string
    {
        if (trim($date) === '') {
            return '';
        }

        try {
            return (new DateTimeImmutable($date))->format(DATE_RSS);
        } catch (Throwable) {
            return '';
        }
    }

    private static function isoDate(string $date): string
    {
        if (trim($date) === '') {
            return '';
        }

        try {
            return (new DateTimeImmutable($date))->format('Y-m-d');
        } catch (Throwable) {
            return '';
        }
    }

    private static function isoDateTime(string $date): string
    {
        if (trim($date) === '') {
            return '';
        }

        try {
            return (new DateTimeImmutable($date))->format(DATE_ATOM);
        } catch (Throwable) {
            return '';
        }
    }
}
