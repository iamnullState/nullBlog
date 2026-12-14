<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once dirname(__DIR__) . '/src/Config/bootstrap.php';

use App\Core\AppKey;
use App\Core\Auth;
use App\Core\ContentRenderer;
use App\Core\Hooks;
use App\Core\Password;
use App\Core\Router;
use App\Core\Security;
use App\Model\Post;

$passed = 0;
$failed = 0;

function test(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        $passed++;
        echo "[PASS] {$name}" . PHP_EOL;
    } catch (Throwable $e) {
        $failed++;
        echo "[FAIL] {$name}: {$e->getMessage()}" . PHP_EOL;
    }
}

function assertTrue(bool $cond, string $message = 'Assertion failed'): void
{
    if (!$cond) {
        throw new RuntimeException($message);
    }
}

function assertSame(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        $prefix = $message !== '' ? $message . ' — ' : '';
        throw new RuntimeException(
            $prefix . 'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)
        );
    }
}

// 1. AppKey tests
test('AppKey generates 256-bit base64 keys and rejects weak keys', static function (): void {
    $original = $_ENV['APP_KEY'] ?? null;
    try {
        $generated = AppKey::generate();
        assertTrue(str_starts_with($generated, 'base64:'), 'Expected base64: prefix');

        $_ENV['APP_KEY'] = 'too-short';
        assertTrue(!AppKey::isConfigured(), 'Weak APP_KEY must be rejected');

        $_ENV['APP_KEY'] = $generated;
        assertTrue(AppKey::isConfigured(), 'Valid 256-bit APP_KEY must be accepted');
        assertSame(32, strlen(AppKey::require()), 'Decoded key must be 32 bytes');
    } finally {
        if ($original === null) {
            unset($_ENV['APP_KEY']);
        } else {
            $_ENV['APP_KEY'] = $original;
        }
    }
});

// 2. OWASP Password policy & APP_KEY peppering tests
test('Password enforces OWASP validation rules', static function (): void {
    assertTrue(Password::validate('short', 'admin') !== [], 'Must reject <12 chars');
    assertTrue(Password::validate('alllowercaseonly', 'admin') !== [], 'Must reject <3 char classes');
    assertTrue(Password::validate('AAAAbcdefg12!', 'admin') !== [], 'Must reject 4+ repeated chars');
    assertTrue(Password::validate('Password1234', 'admin') !== [], 'Must reject common password');
    assertTrue(Password::validate('SuperAdmin!2026', 'admin') !== [], 'Must reject username substring');
    assertTrue(Password::validate('MyContact!2026', 'other', 'contact@example.com') !== [], 'Must reject email local-part');
    assertSame([], Password::validate('Correct-Horse-99!', 'testuser', 'admin@example.com'));
});

test('Password hashes with APP_KEY pepper + Argon2id and binds to APP_KEY', static function (): void {
    $original = $_ENV['APP_KEY'] ?? null;
    try {
        $_ENV['APP_KEY'] = AppKey::generate();
        $hash = Password::hash('Correct-Horse-99!');
        if (defined('PASSWORD_ARGON2ID')) {
            assertTrue(str_starts_with($hash, '$argon2id$'), 'Expected Argon2id hash');
        }
        assertTrue(Password::verify('Correct-Horse-99!', $hash), 'Verify must pass with matching APP_KEY');
        assertTrue(!Password::verify('Wrong-Password-99!', $hash), 'Verify must fail on wrong password');

        $_ENV['APP_KEY'] = AppKey::generate();
        assertTrue(!Password::verify('Correct-Horse-99!', $hash), 'Verify must fail when APP_KEY changes');
    } finally {
        if ($original === null) {
            unset($_ENV['APP_KEY']);
        } else {
            $_ENV['APP_KEY'] = $original;
        }
    }
});

// 3. Security redirect & CSRF tests
test('Security::safeRedirectPath handles ports, query strings, and open redirects', static function (): void {
    $_SERVER['HTTP_HOST'] = 'nullblog.ddev.site:8443';
    assertSame('/posts?q=php&page=2', Security::safeRedirectPath('https://nullblog.ddev.site:8443/posts?q=php&page=2'));
    assertSame('/admin/settings?tab=blog', Security::safeRedirectPath('/admin/settings?tab=blog'));
    assertSame('/', Security::safeRedirectPath('https://evil.example/admin'));
    assertSame('/', Security::safeRedirectPath('//evil.example/admin'));
    assertSame('/', Security::safeRedirectPath("/ok\r\nSet-Cookie: evil=1"));
});

// 4. ContentRenderer Markdown & HTML sanitization tests
test('ContentRenderer renders ordered lists, grouped blockquotes, and protects inline code/URLs', static function (): void {
    $md = "1. Alpha\n2. Beta\n\n> Quote one\n> Quote two\n\nRun `a * b * c` and visit [docs](https://example.com/a*b*c) with *em* and **strong**.";
    $html = ContentRenderer::renderMarkdown($md);

    assertTrue(str_contains($html, "<ol>\n<li>Alpha</li>\n<li>Beta</li>\n</ol>"), 'Ordered list missing');
    assertSame(1, substr_count($html, '<blockquote>'), 'Blockquotes should be grouped');
    assertTrue(str_contains($html, '<code>a * b * c</code>'), 'Inline code corrupted');
    assertTrue(str_contains($html, 'href="https://example.com/a*b*c"'), 'Link URL corrupted');
    assertTrue(str_contains($html, '<em>em</em>') && str_contains($html, '<strong>strong</strong>'), 'Emphasis failed');
});

test('ContentRenderer::sanitizeHtml strips XSS and enforces rel on external links', static function (): void {
    $dirty = '<script>alert(1)</script><p onclick="evil()">Hi <a href="https://example.com" rel="opener">Link</a> <a href="javascript:alert(1)">Bad</a></p>';
    $clean = ContentRenderer::sanitizeHtml($dirty);

    assertTrue(!str_contains($clean, '<script'), 'Script tag must be removed');
    assertTrue(!str_contains($clean, 'onclick'), 'Event handler must be removed');
    assertTrue(!str_contains($clean, 'javascript:'), 'javascript: URL must be removed');
    assertTrue(str_contains($clean, 'rel="noopener noreferrer"'), 'External link must keep rel="noopener noreferrer"');
});

test('ContentRenderer renders GFM Markdown tables and preserves safe HTML tables', static function (): void {
    $md = "| Feature | Status |\n| --- | --- |\n| Tables | **Done** |\n| XSS | `<script>` |";
    $html = ContentRenderer::renderMarkdown($md);

    assertTrue(str_contains($html, '<table><thead><tr><th scope="col">Feature</th><th scope="col">Status</th></tr></thead>'), 'Table header missing');
    assertTrue(str_contains($html, '<td><strong>Done</strong></td>'), 'Inline markdown in table cell failed');
    assertTrue(str_contains($html, '<td><code>&lt;script&gt;</code></td>'), 'Script inside code cell must be escaped');

    $san = ContentRenderer::sanitizeHtml('<table onclick="bad()"><thead><tr><th>Col</th></tr></thead><tbody><tr><td>Val</td></tr></tbody></table>');
    assertTrue(str_contains($san, '<table>') && !str_contains($san, 'onclick'), 'HTML table sanitization failed');
});

// 5. Router dynamic parameter dispatch test
test('Router dispatches GET routes with named parameters', static function (): void {
    $router = new Router();
    $captured = null;
    $router->get('/posts/{slug}', static function (string $slug) use (&$captured): void {
        $captured = $slug;
    });

    $router->dispatch('GET', '/posts/hello-world?ref=test');
    assertSame('hello-world', $captured);
});

// 6. Hooks priority ordering test
test('Hooks executes filters in ascending priority order', static function (): void {
    Hooks::clear();
    Hooks::addFilter('test.chain', static fn(string $v): string => $v . 'B', 20);
    Hooks::addFilter('test.chain', static fn(string $v): string => $v . 'A', 5);
    assertSame('startAB', Hooks::applyFilter('test.chain', 'start'));
    Hooks::clear();
});

// 7. Auth rate-limit pruning test
test('Auth::pruneRateLimits removes expired lock files and preserves active locks', static function (): void {
    $dir = STORAGE_PATH . '/rate_limits';
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }

    $expiredFile = $dir . '/login_test_expired.json';
    $activeFile = $dir . '/login_test_active.json';

    file_put_contents($expiredFile, json_encode(['count' => 5, 'locked_until' => time() - 60]));
    file_put_contents($activeFile, json_encode(['count' => 5, 'locked_until' => time() + 600]));

    try {
        $removed = Auth::pruneRateLimits();
        assertTrue($removed >= 1, 'Expected at least 1 expired file removed');
        assertTrue(!is_file($expiredFile), 'Expired file should be deleted');
        assertTrue(is_file($activeFile), 'Active lock file should remain');
    } finally {
        @unlink($expiredFile);
        @unlink($activeFile);
    }
});

// 8. Post timestamp & reading time tests
test('Post::formatTimestamp formats ISO dates in 24-hour format', static function (): void {
    assertSame('2026-12-14 17:46:18', Post::formatTimestamp('2026-12-14T17:46:18Z'));
    assertSame('', Post::formatTimestamp(''));
    assertSame('', Post::formatTimestamp(null));
});

test('Post::readingTimeMinutes estimates reading time accurately', static function (): void {
    assertSame(1, Post::readingTimeMinutes('Short post.'));
    $fourFiftyWords = implode(' ', array_fill(0, 450, 'word'));
    assertSame(3, Post::readingTimeMinutes($fourFiftyWords));
    assertSame(1, Post::readingTimeMinutes('<p><strong>Hello</strong> world</p>'));
});

echo PHP_EOL . sprintf('Results: %d passed, %d failed', $passed, $failed) . PHP_EOL;
exit($failed > 0 ? 1 : 0);
