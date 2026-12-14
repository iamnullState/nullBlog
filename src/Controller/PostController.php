<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Security;
use App\Model\Post;
use Throwable;

class PostController extends Controller
{
    public function index(): void
    {
        $posts = [];
        $currentPage = max(1, (int) ($_GET['page'] ?? 1));
        $totalPages = 1;
        $search = trim((string) ($_GET['q'] ?? ''));
        $rawCategory = trim((string) ($_GET['category'] ?? ''));
        $rawTag = trim((string) ($_GET['tag'] ?? ''));
        $categorySlug = preg_match('/^[a-z0-9-]{1,120}$/i', $rawCategory) ? $rawCategory : null;
        $tagSlug = preg_match('/^[a-z0-9-]{1,120}$/i', $rawTag) ? $rawTag : null;
        $error = null;
        $debug = filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN);

        try {
            $result = Post::paginatePublished($currentPage, 10, $search, $categorySlug, $tagSlug);
            $posts = $result['items'];
            $currentPage = $result['page'];
            $totalPages = $result['totalPages'];
        } catch (Throwable $e) {
            Security::logError('PostController::index failed: ' . $e->getMessage());
            $error = $debug ? $e->getMessage() : 'Posts are temporarily unavailable.';
        }

        $queryParams = [];
        if ($search !== '') {
            $queryParams['q'] = $search;
        }
        if ($categorySlug !== null) {
            $queryParams['category'] = $categorySlug;
        }
        if ($tagSlug !== null) {
            $queryParams['tag'] = $tagSlug;
        }
        $paginationBaseUrl = '/posts' . ($queryParams !== [] ? '?' . http_build_query($queryParams) : '');

        $this->render('posts/index', [
            'title'             => 'Posts',
            'posts'             => $posts,
            'currentPage'       => $currentPage,
            'totalPages'        => $totalPages,
            'error'             => $error,
            'search'            => $search,
            'categorySlug'      => $categorySlug,
            'tagSlug'           => $tagSlug,
            'paginationBaseUrl' => $paginationBaseUrl,
        ]);
    }

    public function show(string $slug): void
    {
        // Strict allowlist validation for URL slugs (OWASP-IV-002 / OWASP-IV-003)
        if ($slug === '' || strlen($slug) > 120 || !preg_match('/^[a-z0-9-]+$/i', $slug)) {
            $this->notFound('The requested post could not be found.');
            return;
        }

        try {
            $post = Post::findBySlug($slug);
        } catch (Throwable $e) {
            Security::logError('PostController::show failed: ' . $e->getMessage());
            $this->notFound('Unable to load post at this time.');
            return;
        }

        if ($post === null) {
            $this->notFound('The requested post could not be found.');
            return;
        }

        // Prevent unauthenticated visitors from viewing unpublished draft posts
        $isDraftPreview = (($post['status'] ?? 'draft') !== 'published');
        if ($isDraftPreview && !Auth::check()) {
            $this->notFound('The requested post could not be found.');
            return;
        }

        $adjacent = ['prev' => null, 'next' => null];
        if (!$isDraftPreview) {
            try {
                $adjacent = Post::adjacentPublished($post);
            } catch (Throwable) {
                // Non-fatal
            }
        }

        $this->render('posts/show', [
            'title'          => (string) ($post['title'] ?? 'Post'),
            'post'           => $post,
            'isDraftPreview' => $isDraftPreview,
            'adjacent'       => $adjacent,
        ]);
    }
}
