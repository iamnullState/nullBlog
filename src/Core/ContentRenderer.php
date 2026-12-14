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
        'table', 'thead', 'tbody', 'tr', 'th', 'td',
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
        $lineCount = count($lines);
        $html = [];
        $inCodeBlock = false;
        $codeLines = [];
        $listType = null; // 'ul' | 'ol' | null
        $blockquoteLines = [];
        $paragraph = [];

        $flushParagraph = static function () use (&$paragraph, &$html): void {
            if ($paragraph !== []) {
                $html[] = '<p>' . self::renderInlineMarkdown(implode("\n", $paragraph)) . '</p>';
                $paragraph = [];
            }
        };

        $closeList = static function () use (&$listType, &$html): void {
            if ($listType !== null) {
                $html[] = "</{$listType}>";
                $listType = null;
            }
        };

        $flushBlockquote = static function () use (&$blockquoteLines, &$html): void {
            if ($blockquoteLines !== []) {
                $html[] = '<blockquote><p>' . self::renderInlineMarkdown(implode("\n", $blockquoteLines)) . '</p></blockquote>';
                $blockquoteLines = [];
            }
        };

        for ($idx = 0; $idx < $lineCount; $idx++) {
            $line = $lines[$idx];

            if (str_starts_with(trim($line), '```')) {
                $flushParagraph();
                $closeList();
                $flushBlockquote();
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
                $flushBlockquote();
                continue;
            }

            // GFM Markdown table: header row followed by | --- | --- | separator row
            if (
                str_contains($trimmed, '|') &&
                ($idx + 1) < $lineCount &&
                self::isMarkdownTableSeparator(trim($lines[$idx + 1]))
            ) {
                $flushParagraph();
                $closeList();
                $flushBlockquote();

                $headers = self::parseMarkdownTableRow($trimmed);
                $idx += 2; // Skip header and separator
                $rows = [];
                while ($idx < $lineCount && trim($lines[$idx]) !== '' && str_contains($lines[$idx], '|')) {
                    $rows[] = self::parseMarkdownTableRow(trim($lines[$idx]));
                    $idx++;
                }
                $idx--; // Compensate for outer for-loop increment

                $tableHtml = '<table><thead><tr>';
                foreach ($headers as $cell) {
                    $tableHtml .= '<th scope="col">' . self::renderInlineMarkdown($cell) . '</th>';
                }
                $tableHtml .= '</tr></thead><tbody>';
                $colCount = count($headers);
                foreach ($rows as $rowCells) {
                    $tableHtml .= '<tr>';
                    for ($c = 0; $c < $colCount; $c++) {
                        $tableHtml .= '<td>' . self::renderInlineMarkdown($rowCells[$c] ?? '') . '</td>';
                    }
                    $tableHtml .= '</tr>';
                }
                $tableHtml .= '</tbody></table>';
                $html[] = $tableHtml;
                continue;
            }

            if (preg_match('/^---+$|^\*\*\*+$/', $trimmed)) {
                $flushParagraph();
                $closeList();
                $flushBlockquote();
                $html[] = '<hr>';
                continue;
            }

            if (preg_match('/^(#{1,4})\s+(.+)$/', $trimmed, $m)) {
                $flushParagraph();
                $closeList();
                $flushBlockquote();
                $level = min(4, max(2, strlen($m[1]) + 1));
                $html[] = "<h{$level}>" . self::renderInlineMarkdown($m[2]) . "</h{$level}>";
                continue;
            }

            if (preg_match('/^>\s?(.*)$/', $trimmed, $m)) {
                $flushParagraph();
                $closeList();
                $blockquoteLines[] = $m[1];
                continue;
            }

            $flushBlockquote();

            if (preg_match('/^[-*]\s+(.+)$/', $trimmed, $m)) {
                $flushParagraph();
                if ($listType !== 'ul') {
                    $closeList();
                    $html[] = '<ul>';
                    $listType = 'ul';
                }
                $html[] = '<li>' . self::renderInlineMarkdown($m[1]) . '</li>';
                continue;
            }

            if (preg_match('/^\d+\.\s+(.+)$/', $trimmed, $m)) {
                $flushParagraph();
                if ($listType !== 'ol') {
                    $closeList();
                    $html[] = '<ol>';
                    $listType = 'ol';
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
        $flushBlockquote();

        return implode("\n", $html);
    }

    private static function isMarkdownTableSeparator(string $line): bool
    {
        $clean = trim($line, '| ');
        if ($clean === '' || !str_contains($line, '-')) {
            return false;
        }

        return (bool) preg_match('/^:?-{3,}:?(?:\s*\|\s*:?-{3,}:?)*$/', $clean);
    }

    /**
     * @return array<int, string>
     */
    private static function parseMarkdownTableRow(string $line): array
    {
        $trimmed = trim($line);
        if (str_starts_with($trimmed, '|')) {
            $trimmed = substr($trimmed, 1);
        }
        if (str_ends_with($trimmed, '|')) {
            $trimmed = substr($trimmed, 0, -1);
        }

        return array_map('trim', explode('|', $trimmed));
    }

    private static function renderInlineMarkdown(string $text): string
    {
        $escaped = View::e($text);
        $placeholders = [];
        $stash = static function (string $html) use (&$placeholders): string {
            $token = "\x00PH" . count($placeholders) . "\x00";
            $placeholders[$token] = $html;
            return $token;
        };

        // Inline code (stashed so *, **, and []() inside code spans are never transformed)
        $escaped = (string) preg_replace_callback(
            '/`([^`]+)`/',
            static fn(array $m): string => $stash('<code>' . $m[1] . '</code>'),
            $escaped
        );

        // Images: ![alt](url) with optional {.img-fluid .size-normal .align-center .float-none}
        $escaped = (string) preg_replace_callback(
            '/!\[([^\]]*)\]\(([^)\s]+)\)(?:\{([^}]*)\})?/',
            static function (array $m) use ($stash): string {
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
                return $stash('<img src="' . View::e($url) . '" alt="' . $m[1] . '"' . $classAttr . '>');
            },
            $escaped
        );

        // Links: [text](url)
        $escaped = (string) preg_replace_callback(
            '/\[([^\]]+)\]\(([^)\s]+)\)/',
            static function (array $m) use ($stash): string {
                $url = self::sanitizeUrl(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'), false);
                if ($url === null) {
                    return $m[1];
                }
                $rel = str_starts_with($url, '/') ? '' : ' rel="noopener noreferrer"';
                return $stash('<a href="' . View::e($url) . '"' . $rel . '>' . $m[1] . '</a>');
            },
            $escaped
        );

        // Bold and italic
        $escaped = (string) preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $escaped);
        $escaped = (string) preg_replace('/\*([^*]+)\*/', '<em>$1</em>', $escaped);

        if ($placeholders !== []) {
            $escaped = strtr($escaped, $placeholders);
        }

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

        $enforceExternalRel = false;

        foreach ($attrNames as $name) {
            $lower = strtolower($name);

            if ($tag === 'a' && $lower === 'href') {
                $safe = self::sanitizeUrl($el->getAttribute($name), false);
                if ($safe === null) {
                    $el->removeAttribute($name);
                } else {
                    $el->setAttribute('href', $safe);
                    if (!str_starts_with($safe, '/')) {
                        $enforceExternalRel = true;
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
                $el->setAttribute('alt', trim(mb_substr($el->getAttribute($name), 0, 255)));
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

        if ($enforceExternalRel) {
            $el->setAttribute('rel', 'noopener noreferrer');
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
