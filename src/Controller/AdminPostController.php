<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\ContentRenderer;
use App\Core\Controller;
use App\Core\Hooks;
use App\Core\Security;
use App\Model\Category;
use App\Model\Media;
use App\Model\Post;
use App\Model\Setting;
use App\Model\Tag;
use App\Model\User;
use Throwable;

class AdminPostController extends Controller
{
    public function index(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $posts = [];
        $currentPage = max(1, (int) ($_GET['page'] ?? 1));
        $totalPages = 1;
        $totalPosts = 0;
        $search = trim((string) ($_GET['q'] ?? ''));
        $rawStatus = trim((string) ($_GET['status'] ?? ''));
        $statusFilter = in_array($rawStatus, ['draft', 'published'], true) ? $rawStatus : null;
        $error = null;

        try {
            $result = Post::paginateAdmin($currentPage, 25, $search, $statusFilter);
            $posts = $result['items'];
            $currentPage = $result['page'];
            $totalPages = $result['totalPages'];
            $totalPosts = $result['total'];
        } catch (Throwable $e) {
            Security::logError('AdminPostController::index failed: ' . $e->getMessage());
            $error = 'Posts table is unavailable. Run ddev php bin/migrate.php first.';
        }

        $queryParams = [];
        if ($search !== '') {
            $queryParams['q'] = $search;
        }
        if ($statusFilter !== null) {
            $queryParams['status'] = $statusFilter;
        }
        $paginationBaseUrl = '/admin/posts' . ($queryParams !== [] ? '?' . http_build_query($queryParams) : '');

        $this->renderAdmin('admin/posts/index', [
            'title'             => 'Posts',
            'activeNav'         => 'posts',
            'posts'             => $posts,
            'currentPage'       => $currentPage,
            'totalPages'        => $totalPages,
            'totalPosts'        => $totalPosts,
            'search'            => $search,
            'statusFilter'      => $statusFilter ?? '',
            'paginationBaseUrl' => $paginationBaseUrl,
            'error'             => $error,
            'success'           => isset($_GET['saved'])
                ? 'Post saved.'
                : (isset($_GET['deleted'])
                    ? 'Post deleted.'
                    : (isset($_GET['pinned']) ? 'Post pin status updated.' : null)),
        ]);
    }

    public function createForm(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $editorMode = $this->currentEditorMode();

        $this->renderAdmin('admin/posts/form', [
            'title'      => 'New Post',
            'activeNav'  => 'posts',
            'action'     => '/admin/posts',
            'isEdit'     => false,
            'editorMode' => $editorMode,
            'post'       => [
                'title'             => '',
                'subject'           => '',
                'slug'              => '',
                'category_id'       => '',
                'featured_media_id' => '',
                'sub_content'       => '',
                'content'           => '',
                'content_format'    => $editorMode,
                'status'            => 'draft',
                'is_pinned'         => 0,
                'tags_csv'          => '',
            ],
            'categories' => $this->safeCategories(),
            'mediaList'  => $this->safeMedia(),
            'commonTags' => $this->safeCommonTags(),
            'errors'     => [],
        ]);
    }

    public function store(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $editorMode = $this->currentEditorMode();
        [$data, $tagNames, $errors] = $this->extractAndValidate($_POST, $editorMode, null);

        if ($errors !== []) {
            http_response_code(422);
            $this->renderAdmin('admin/posts/form', [
                'title'      => 'New Post',
                'activeNav'  => 'posts',
                'action'     => '/admin/posts',
                'isEdit'     => false,
                'editorMode' => $editorMode,
                'post'       => array_merge($data, ['tags_csv' => implode(', ', $tagNames)]),
                'categories' => $this->safeCategories(),
                'mediaList'  => $this->safeMedia(),
                'commonTags' => $this->safeCommonTags(),
                'errors'     => $errors,
            ]);
            return;
        }

        $data['user_id'] = $this->currentUserId();
        $data['published_at'] = $data['status'] === 'published' ? date('Y-m-d H:i:s') : null;

        $postId = Post::create($data);
        $this->syncTagsByName($postId, $tagNames);
        Hooks::doAction('post.saved', $postId, $data);

        $this->redirect('/admin/posts?saved=1');
    }

    public function editForm(string $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $postId = ctype_digit($id) ? (int) $id : 0;
        $post = $postId > 0 ? Post::find($postId) : null;

        if ($post === null) {
            $this->notFoundAdmin('Post not found.');
            return;
        }

        $post = Post::attachRelations($post);
        $tagNames = array_map(static fn(array $t): string => (string) ($t['name'] ?? ''), $post['tags'] ?? []);
        $post['tags_csv'] = implode(', ', array_filter($tagNames));

        $storedFormat = (string) ($post['content_format'] ?? '');
        $editorMode = in_array($storedFormat, ['markdown', 'richtext'], true)
            ? $storedFormat
            : $this->currentEditorMode();

        $this->renderAdmin('admin/posts/form', [
            'title'      => 'Edit Post',
            'activeNav'  => 'posts',
            'action'     => '/admin/posts/' . $postId,
            'isEdit'     => true,
            'editorMode' => $editorMode,
            'post'       => $post,
            'categories' => $this->safeCategories(),
            'mediaList'  => $this->safeMedia(),
            'commonTags' => $this->safeCommonTags(),
            'errors'     => [],
        ]);
    }

    public function update(string $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $postId = ctype_digit($id) ? (int) $id : 0;
        $existing = $postId > 0 ? Post::find($postId) : null;

        if ($existing === null) {
            $this->notFoundAdmin('Post not found.');
            return;
        }

        $storedFormat = (string) ($existing['content_format'] ?? '');
        $editorMode = in_array($storedFormat, ['markdown', 'richtext'], true)
            ? $storedFormat
            : $this->currentEditorMode();
        [$data, $tagNames, $errors] = $this->extractAndValidate($_POST, $editorMode, $postId);

        if ($errors !== []) {
            http_response_code(422);
            $this->renderAdmin('admin/posts/form', [
                'title'      => 'Edit Post',
                'activeNav'  => 'posts',
                'action'     => '/admin/posts/' . $postId,
                'isEdit'     => true,
                'editorMode' => $editorMode,
                'post'       => array_merge($existing, $data, ['tags_csv' => implode(', ', $tagNames)]),
                'categories' => $this->safeCategories(),
                'mediaList'  => $this->safeMedia(),
                'commonTags' => $this->safeCommonTags(),
                'errors'     => $errors,
            ]);
            return;
        }

        if ($data['status'] === 'published' && empty($existing['published_at'])) {
            $data['published_at'] = date('Y-m-d H:i:s');
        } elseif ($data['status'] === 'draft') {
            $data['published_at'] = null;
        }

        Post::update($postId, $data);
        $this->syncTagsByName($postId, $tagNames);
        Hooks::doAction('post.saved', $postId, $data);

        $this->redirect('/admin/posts?saved=1');
    }

    public function togglePin(string $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $postId = ctype_digit($id) ? (int) $id : 0;
        $existing = $postId > 0 ? Post::find($postId) : null;
        if ($existing !== null) {
            $next = !empty($existing['is_pinned']) ? 0 : 1;
            Post::update($postId, ['is_pinned' => $next]);
        }

        $this->redirect('/admin/posts?pinned=1');
    }

    public function delete(string $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $postId = ctype_digit($id) ? (int) $id : 0;
        if ($postId > 0) {
            Post::delete($postId);
            Hooks::doAction('post.deleted', $postId);
        }

        $this->redirect('/admin/posts?deleted=1');
    }

    /**
     * @param array<string, mixed> $input
     * @return array{0: array<string, mixed>, 1: array<int, string>, 2: array<int, string>}
     */
    private function extractAndValidate(array $input, string $defaultFormat, ?int $ignorePostId): array
    {
        $errors = [];

        $title = trim((string) ($input['title'] ?? ''));
        $subject = trim((string) ($input['subject'] ?? ''));
        $rawSlug = trim((string) ($input['slug'] ?? ''));
        $slug = self::slugify($rawSlug !== '' ? $rawSlug : $title);
        $subContent = (string) ($input['sub_content'] ?? '');
        $content = (string) ($input['content'] ?? '');
        $format = trim((string) ($input['content_format'] ?? $defaultFormat));
        if (!in_array($format, ['markdown', 'richtext'], true)) {
            $format = $defaultFormat;
        }

        $status = trim((string) ($input['status'] ?? 'draft'));
        if (!in_array($status, ['draft', 'published'], true)) {
            $status = 'draft';
        }

        $catRaw = trim((string) ($input['category_id'] ?? ''));
        $categoryId = ctype_digit($catRaw) && (int) $catRaw > 0 ? (int) $catRaw : null;

        $mediaRaw = trim((string) ($input['featured_media_id'] ?? ''));
        $featuredMediaId = ctype_digit($mediaRaw) && (int) $mediaRaw > 0 ? (int) $mediaRaw : null;

        $tagsRaw = (string) ($input['tags'] ?? '');
        $tagNames = array_values(array_unique(array_filter(
            array_map('trim', explode(',', $tagsRaw)),
            static fn(string $t): bool => $t !== '' && mb_strlen($t) <= 60
        )));

        if ($title === '' || mb_strlen($title) > 255) {
            $errors[] = 'Title is required (max 255 characters).';
        }

        if ($categoryId !== null && Category::find($categoryId) === null) {
            $errors[] = 'Selected category does not exist.';
            $categoryId = null;
        }

        if ($featuredMediaId !== null && Media::find($featuredMediaId) === null) {
            $errors[] = 'Selected featured photo does not exist.';
            $featuredMediaId = null;
        }

        if ($slug === '' || strlen($slug) > 120) {
            $errors[] = 'A valid URL slug could not be generated.';
        } else {
            $existingSlug = Post::findBy('slug', $slug);
            if ($existingSlug !== null && (int) $existingSlug['id'] !== $ignorePostId) {
                $errors[] = "Slug '{$slug}' is already in use.";
            }
        }

        // Sanitize rich text HTML on save (defense-in-depth alongside render sanitization)
        if ($format === 'richtext') {
            $subContent = ContentRenderer::sanitizeHtml($subContent);
            $content = ContentRenderer::sanitizeHtml($content);
        } else {
            $subContent = trim($subContent);
            $content = trim($content);
        }

        if (trim(strip_tags($content)) === '') {
            $errors[] = 'Post content is required.';
        }

        $data = [
            'category_id'       => $categoryId,
            'featured_media_id' => $featuredMediaId,
            'title'             => $title,
            'subject'           => $subject !== '' ? mb_substr($subject, 0, 255) : null,
            'slug'              => $slug,
            'sub_content'       => $subContent !== '' ? $subContent : null,
            'content'           => $content,
            'content_format'    => $format,
            'status'            => $status,
            'is_pinned'         => !empty($input['is_pinned']) ? 1 : 0,
        ];

        return [$data, $tagNames, $errors];
    }

    /**
     * @param array<int, string> $tagNames
     */
    private function syncTagsByName(int $postId, array $tagNames): void
    {
        $tagIds = [];
        foreach ($tagNames as $name) {
            $slug = self::slugify($name);
            if ($slug === '') {
                continue;
            }
            $existing = Tag::findBySlug($slug);
            if ($existing !== null) {
                $tagIds[] = (int) $existing['id'];
            } else {
                $tagIds[] = Tag::create(['name' => $name, 'slug' => $slug]);
            }
        }

        Tag::syncForPost($postId, $tagIds);
    }

    private function currentEditorMode(): string
    {
        try {
            $mode = Setting::getValue('editor_mode', 'markdown') ?? 'markdown';
            return in_array($mode, ['markdown', 'richtext'], true) ? $mode : 'markdown';
        } catch (Throwable) {
            return 'markdown';
        }
    }

    private function currentUserId(): ?int
    {
        $username = Auth::user();
        if ($username === null) {
            return null;
        }

        try {
            $user = User::findByUsername($username);
            return $user !== null ? (int) $user['id'] : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function safeCategories(): array
    {
        try {
            return Category::all('name', 'ASC');
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function safeMedia(): array
    {
        try {
            return Media::all('created_at', 'DESC', 50);
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function safeCommonTags(): array
    {
        try {
            return Tag::mostUsed(15);
        } catch (Throwable) {
            return [];
        }
    }

    private static function slugify(string $text): string
    {
        $slug = strtolower(trim($text));
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');

        return substr($slug, 0, 120);
    }
}
