<?php

declare(strict_types=1);

namespace App\Core;

use DOMDocument;
use DOMElement;
use DOMNode;

class ContentRenderer
{
    /** @var array<int, string> */
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's',
        'h2', 'h3', 'h4', 'ul', 'ol', 'li',
        'blockquote', 'pre', 'code', 'hr', 'a', 'img',
    ];

    /** @var array<int, string> */
    private const ALLOWED_IMG_CLASSES = [
        'img-fluid',
        'size-small',
        'size-normal',
        'size-large',
        'size-full',
        'align-left',
        'align-center',
        'align-right',
        'float-none',
        'float-left',
        'float-right',
    ];

    /**
     * Render stored post content safely based on its format ('markdown' or 'richtext').
     *
     * @param array<string, mixed> $context Optional context passed to plugin hooks (e.g. ['post' => $post, 'field' => 'content'])
     */
    public static function render(string $text, string $format = 'markdown', array $context = []): string
    {
        $text = (string) Hooks::applyFilter('post.content.raw', $text, $format, $context);
        if (trim($text) === '') {
            return '';
        }

        $html = $format === 'richtext'
            ? self::sanitizeHtml($text)
            : self::renderMarkdown($text);

        return (string) Hooks::applyFilter('post.content.render', $html, $format, $context);
    }

    /**
     * Sanitize rich-text HTML against XSS using DOMDocument and a strict tag/attribute allowlist.
     */
    public static function sanitizeHtml(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div>' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $wrapper = $dom->getElementsByTagName('div')->item(0);
        if ($wrapper === null) {
            return '';
        }

        self::cleanNode($wrapper);

        $output = '';
        foreach ($wrapper->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    /**
     * Convert Markdown to safe HTML (all raw HTML is escaped first).
     */
    public static function renderMarkdown(string $markdown): string
    {
        $markdown = str_replace(["\r\n", "\r"], "\n", trim($markdown));
        if ($markdown === '') {
            return '';
        }

        $lines = explode("\n", $markdown);
        $html = [];
        $inCodeBlock = false;
        $codeLines = [];
        $inList = false;
        $paragraph = [];

        $flushParagraph = static function () use (&$paragraph, &$html): void {
            if ($paragraph !== []) {
                $html[] = '<p>' . self::renderInlineMarkdown(implode("\n", $paragraph)) . '</p>';
                $paragraph = [];
            }
        };

        $closeList = static function () use (&$inList, &$html): void {
            if ($inList) {
                $html[] = '</ul>';
                $inList = false;
            }
        };

        foreach ($lines as $line) {
            if (str_starts_with(trim($line), '```')) {
                $flushParagraph();
                $closeList();
                if ($inCodeBlock) {
                    $html[] = '<pre><code>' . View::e(implode("\n", $codeLines)) . '</code></pre>';
                    $codeLines = [];
                    $inCodeBlock = false;
                } else {
                    $inCodeBlock = true;
                }
                continue;
            }

            if ($inCodeBlock) {
                $codeLines[] = $line;
                continue;
            }

            $trimmed = trim($line);

            if ($trimmed === '') {
                $flushParagraph();
                $closeList();
                continue;
            }

            if (preg_match('/^---+$|^\*\*\*+$/', $trimmed)) {
                $flushParagraph();
                $closeList();
                $html[] = '<hr>';
                continue;
            }

            if (preg_match('/^(#{1,4})\s+(.+)$/', $trimmed, $m)) {
                $flushParagraph();
                $closeList();
                $level = min(4, max(2, strlen($m[1]) + 1));
                $html[] = "<h{$level}>" . self::renderInlineMarkdown($m[2]) . "</h{$level}>";
                continue;
            }

            if (preg_match('/^>\s?(.*)$/', $trimmed, $m)) {
                $flushParagraph();
                $closeList();
                $html[] = '<blockquote><p>' . self::renderInlineMarkdown($m[1]) . '</p></blockquote>';
                continue;
            }

            if (preg_match('/^[-*]\s+(.+)$/', $trimmed, $m)) {
                $flushParagraph();
                if (!$inList) {
                    $html[] = '<ul>';
                    $inList = true;
                }
                $html[] = '<li>' . self::renderInlineMarkdown($m[1]) . '</li>';
                continue;
            }

            $closeList();
            $paragraph[] = $line;
        }

        if ($inCodeBlock) {
            $html[] = '<pre><code>' . View::e(implode("\n", $codeLines)) . '</code></pre>';
        }
        $flushParagraph();
        $closeList();

        return implode("\n", $html);
    }

    private static function renderInlineMarkdown(string $text): string
    {
        $escaped = View::e($text);

        // Inline code
        $escaped = (string) preg_replace('/`([^`]+)`/', '<code>$1</code>', $escaped);

        // Images: ![alt](url) with optional {.img-fluid .size-normal .align-center .float-none}
        $escaped = (string) preg_replace_callback(
            '/!\[([^\]]*)\]\(([^)\s]+)\)(?:\{([^}]*)\})?/',
            static function (array $m): string {
                $url = self::sanitizeUrl(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'), true);
                if ($url === null) {
                    return $m[0];
                }
                $classAttr = '';
                if (!empty($m[3])) {
                    $cleanClasses = self::sanitizeImageClasses($m[3]);
                    if ($cleanClasses !== '') {
                        $classAttr = ' class="' . View::e($cleanClasses) . '"';
                    }
                }
                return '<img src="' . View::e($url) . '" alt="' . $m[1] . '"' . $classAttr . '>';
            },
            $escaped
        );

        // Links: [text](url)
        $escaped = (string) preg_replace_callback(
            '/\[([^\]]+)\]\(([^)\s]+)\)/',
            static function (array $m): string {
                $url = self::sanitizeUrl(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'), false);
                if ($url === null) {
                    return $m[1];
                }
                $rel = str_starts_with($url, '/') ? '' : ' rel="noopener noreferrer"';
                return '<a href="' . View::e($url) . '"' . $rel . '>' . $m[1] . '</a>';
            },
            $escaped
        );

        // Bold and italic
        $escaped = (string) preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $escaped);
        $escaped = (string) preg_replace('/\*([^*]+)\*/', '<em>$1</em>', $escaped);

        return nl2br($escaped);
    }

    private static function cleanNode(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                // Drop dangerous container elements and their contents entirely
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'form'], true)) {
                    $parent->removeChild($child);
                    continue;
                }

                // Unwrap disallowed tags while keeping safe inner text/children
                if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                    self::cleanNode($child);
                    while ($child->firstChild !== null) {
                        $parent->insertBefore($child->firstChild, $child);
                    }
                    $parent->removeChild($child);
                    continue;
                }

                self::cleanAttributes($child, $tag);
                self::cleanNode($child);
            } elseif ($child->nodeType === XML_COMMENT_NODE) {
                $parent->removeChild($child);
            }
        }
    }

    private static function cleanAttributes(DOMElement $el, string $tag): void
    {
        $attrNames = [];
        foreach ($el->attributes as $attr) {
            $attrNames[] = $attr->name;
        }

        foreach ($attrNames as $name) {
            $lower = strtolower($name);

            if ($tag === 'a' && $lower === 'href') {
                $safe = self::sanitizeUrl($el->getAttribute($name), false);
                if ($safe === null) {
                    $el->removeAttribute($name);
                } else {
                    $el->setAttribute('href', $safe);
                    if (!str_starts_with($safe, '/')) {
                        $el->setAttribute('rel', 'noopener noreferrer');
                    }
                }
                continue;
            }

            if ($tag === 'img' && $lower === 'src') {
                $safe = self::sanitizeUrl($el->getAttribute($name), true);
                if ($safe === null) {
                    $el->removeAttribute($name);
                } else {
                    $el->setAttribute('src', $safe);
                }
                continue;
            }

            if ($tag === 'img' && $lower === 'alt') {
                $el->setAttribute('alt', trim(substr($el->getAttribute($name), 0, 255)));
                continue;
            }

            if ($tag === 'img' && $lower === 'class') {
                $clean = self::sanitizeImageClasses($el->getAttribute($name));
                if ($clean === '') {
                    $el->removeAttribute($name);
                } else {
                    $el->setAttribute('class', $clean);
                }
                continue;
            }

            $el->removeAttribute($name);
        }
    }

    /**
     * Filter image CSS class tokens against the strict OWASP allowlist.
     */
    private static function sanitizeImageClasses(string $raw): string
    {
        $tokens = preg_split('/\s+/', trim($raw)) ?: [];
        $valid = [];

        foreach ($tokens as $token) {
            $token = ltrim($token, '.');
            if (in_array($token, self::ALLOWED_IMG_CLASSES, true) && !in_array($token, $valid, true)) {
                $valid[] = $token;
            }
        }

        return implode(' ', $valid);
    }

    private static function sanitizeUrl(string $url, bool $isImage): ?string
    {
        $url = trim($url);
        if ($url === '' || preg_match('/[\r\n\x00]/', $url)) {
            return null;
        }

        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            if ($isImage && !str_starts_with($url, '/uploads/')) {
                return null;
            }
            return $url;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (in_array($scheme, ['http', 'https'], true)) {
            return $url;
        }

        return null;
    }
}
