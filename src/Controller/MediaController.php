<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\MediaUploader;
use App\Core\Security;
use App\Model\Media;
use App\Model\Post;
use App\Model\User;
use Throwable;

class MediaController extends Controller
{
    public function index(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $items = [];
        $currentPage = max(1, (int) ($_GET['page'] ?? 1));
        $totalPages = 1;
        $totalMedia = 0;
        $error = null;

        try {
            $result = Media::paginate($currentPage, 24, 'created_at', 'DESC');
            $items = $result['items'];
            $currentPage = $result['page'];
            $totalPages = $result['totalPages'];
            $totalMedia = $result['total'];
        } catch (Throwable $e) {
            Security::logError('MediaController::index failed: ' . $e->getMessage());
            $error = 'Media table is unavailable. Run ddev php bin/migrate.php first.';
        }

        $this->renderAdmin('admin/media', [
            'title'       => 'Media Library',
            'activeNav'   => 'media',
            'items'       => $items,
            'currentPage' => $currentPage,
            'totalPages'  => $totalPages,
            'totalMedia'  => $totalMedia,
            'error'       => $error,
            'success'     => isset($_GET['uploaded'])
                ? 'Image uploaded, stripped of metadata, and converted to WebP.'
                : (isset($_GET['updated']) ? 'Media alt text updated.' : null),
        ]);
    }

    public function listJson(): void
    {
        if (!Auth::check()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Unauthorized']);
            return;
        }

        header('Content-Type: application/json; charset=utf-8');

        try {
            $rows = Media::all('id', 'DESC', 100);
            $items = array_map(static fn(array $row): array => [
                'id'            => (int) ($row['id'] ?? 0),
                'filename'      => (string) ($row['filename'] ?? ''),
                'relative_path' => (string) ($row['relative_path'] ?? ''),
                'alt_text'      => (string) ($row['alt_text'] ?? ''),
                'width'         => (int) ($row['width'] ?? 0),
                'height'        => (int) ($row['height'] ?? 0),
                'file_size'     => (int) ($row['file_size'] ?? 0),
                'created_at'    => Post::formatTimestamp((string) ($row['created_at'] ?? '')),
            ], $rows);

            echo json_encode(['items' => $items], JSON_UNESCAPED_SLASHES);
        } catch (Throwable $e) {
            Security::logError('MediaController::listJson failed: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to load media library.']);
        }
    }

    public function upload(): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $altText = trim((string) ($_POST['alt_text'] ?? ''));

        try {
            $processed = MediaUploader::upload($_FILES['image'] ?? [], $altText);

            $userId = null;
            $username = Auth::user();
            if ($username !== null) {
                $user = User::findByUsername($username);
                if ($user !== null) {
                    $userId = (int) $user['id'];
                }
            }

            Media::create([
                'user_id'       => $userId,
                'filename'      => $processed['filename'],
                'relative_path' => $processed['relative_path'],
                'mime_type'     => $processed['mime_type'],
                'file_size'     => $processed['file_size'],
                'width'         => $processed['width'],
                'height'        => $processed['height'],
                'alt_text'      => $processed['alt_text'],
            ]);

            $this->redirect('/admin/media?uploaded=1');
        } catch (Throwable $e) {
            Security::logError('MediaController::upload failed: ' . $e->getMessage());

            $items = [];
            try {
                $items = Media::all('created_at', 'DESC', 100);
            } catch (Throwable) {
                // Ignore secondary failure
            }

            http_response_code(422);
            $this->renderAdmin('admin/media', [
                'title'     => 'Media Library',
                'activeNav' => 'media',
                'items'     => $items,
                'error'     => $e->getMessage(),
                'success'   => null,
            ]);
        }
    }

    public function update(string $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $mediaId = ctype_digit($id) ? (int) $id : 0;
        if ($mediaId > 0 && Media::find($mediaId) !== null) {
            $rawAlt = trim(str_replace(["\r", "\n", "\0"], '', (string) ($_POST['alt_text'] ?? '')));
            $altText = $rawAlt !== '' ? mb_substr($rawAlt, 0, 255) : null;
            Media::update($mediaId, ['alt_text' => $altText]);
        }

        $this->redirect('/admin/media?updated=1');
    }

    public function delete(string $id): void
    {
        if (!$this->requireAdmin()) {
            return;
        }

        $mediaId = ctype_digit($id) ? (int) $id : 0;
        if ($mediaId > 0) {
            $media = Media::find($mediaId);
            if ($media !== null) {
                MediaUploader::deleteFile((string) ($media['relative_path'] ?? ''));
                Media::delete($mediaId);
            }
        }

        $this->redirect('/admin/media');
    }
}
