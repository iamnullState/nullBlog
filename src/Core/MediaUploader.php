<?php

declare(strict_types=1);

namespace App\Core;

use finfo;
use Imagick;
use RuntimeException;

class MediaUploader
{
    private const DEFAULT_MAX_BYTES = 10_485_760; // 10 MB
    private const MAX_DIMENSION = 8000;
    private const WEBP_QUALITY = 82;

    /** @var array<int, string> */
    private const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
    ];

    /**
     * Validate and process an HTTP file upload ($_FILES['image']).
     *
     * Strips all EXIF/GPS/IPTC/XMP metadata, re-encodes to WebP, and assigns a randomized filename.
     *
     * @param array<string, mixed> $file
     * @return array{filename: string, relative_path: string, mime_type: string, file_size: int, width: int, height: int, alt_text: ?string}
     */
    public static function upload(array $file, ?string $altText = null): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException(self::uploadErrorMessage($error));
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Invalid uploaded file.');
        }

        return self::processFile($tmpPath, $altText);
    }

    /**
     * Validate, strip metadata, convert to WebP, and store an image file.
     *
     * @return array{filename: string, relative_path: string, mime_type: string, file_size: int, width: int, height: int, alt_text: ?string}
     */
    public static function processFile(string $sourcePath, ?string $altText = null): array
    {
        if (!is_file($sourcePath) || !is_readable($sourcePath)) {
            throw new RuntimeException('Source image file is unreadable.');
        }

        $maxBytes = (int) env('MEDIA_MAX_BYTES', self::DEFAULT_MAX_BYTES);
        if ($maxBytes <= 0) {
            $maxBytes = self::DEFAULT_MAX_BYTES;
        }

        $size = filesize($sourcePath);
        if ($size === false || $size <= 0 || $size > $maxBytes) {
            throw new RuntimeException('Image exceeds maximum allowed file size.');
        }

        // Verify actual file content MIME type (never trust client filename or MIME header)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($sourcePath);
        if (!in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new RuntimeException('Unsupported image format. Allowed: JPEG, PNG, GIF, WebP.');
        }

        // Verify valid image dimensions and guard against decompression bombs
        $info = @getimagesize($sourcePath);
        if ($info === false || $info[0] < 1 || $info[1] < 1) {
            throw new RuntimeException('Corrupted or unreadable image.');
        }

        if ($info[0] > self::MAX_DIMENSION || $info[1] > self::MAX_DIMENSION) {
            throw new RuntimeException('Image dimensions exceed the maximum allowed size.');
        }

        // Prepare destination directory: public/uploads/YYYY/MM/
        $year = date('Y');
        $month = date('m');
        $subDir = "uploads/{$year}/{$month}";
        $targetDir = PUBLIC_PATH . '/' . $subDir;

        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Unable to create upload directory.');
        }

        // Randomized filename (discards original user filename completely)
        $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(12)) . '.webp';
        $destPath = $targetDir . '/' . $filename;

        // Re-encode pixels to WebP and strip all EXIF/GPS/XMP/IPTC metadata
        [$width, $height] = self::convertAndStripToWebp($sourcePath, $mime, $destPath);
        @chmod($destPath, 0644);

        $finalSize = filesize($destPath);
        $cleanAlt = $altText !== null ? trim(substr($altText, 0, 255)) : null;
        if ($cleanAlt === '') {
            $cleanAlt = null;
        }

        return [
            'filename'      => $filename,
            'relative_path' => '/' . $subDir . '/' . $filename,
            'mime_type'     => 'image/webp',
            'file_size'     => $finalSize !== false ? $finalSize : 0,
            'width'         => $width,
            'height'        => $height,
            'alt_text'      => $cleanAlt,
        ];
    }

    /**
     * Safely delete an uploaded file inside public/uploads/.
     */
    public static function deleteFile(string $relativePath): void
    {
        $clean = ltrim($relativePath, '/');
        if ($clean === '' || str_contains($clean, '..') || str_contains($clean, "\0")) {
            return;
        }

        $uploadsRoot = realpath(PUBLIC_PATH . '/uploads');
        $target = realpath(PUBLIC_PATH . '/' . $clean);

        if (
            $uploadsRoot !== false &&
            $target !== false &&
            str_starts_with($target, $uploadsRoot . DIRECTORY_SEPARATOR) &&
            is_file($target)
        ) {
            @unlink($target);
        }
    }

    /**
     * Re-encode image to WebP without any metadata, returning [width, height].
     *
     * @return array{0: int, 1: int}
     */
    private static function convertAndStripToWebp(string $sourcePath, string $mime, string $destPath): array
    {
        // Prefer Imagick when available with WebP support
        if (extension_loaded('imagick') && class_exists(Imagick::class)) {
            $formats = Imagick::queryFormats('WEBP');
            if ($formats !== []) {
                $img = new Imagick($sourcePath);
                try {
                    if ($img->getNumberImages() > 1) {
                        $img = $img->coalesceImages();
                        $img->setIteratorIndex(0);
                    }
                    $img->autoOrient();
                    // Strip all EXIF, GPS, IPTC, XMP, ICC, and comment profiles
                    $img->stripImage();
                    $img->setImageFormat('webp');
                    $img->setImageCompressionQuality(self::WEBP_QUALITY);
                    $img->writeImage($destPath);

                    return [$img->getImageWidth(), $img->getImageHeight()];
                } finally {
                    $img->clear();
                    $img->destroy();
                }
            }
        }

        // Fallback to GD (re-drawing pixels onto a clean canvas strips 100% of metadata)
        if (!extension_loaded('gd') || !function_exists('imagewebp')) {
            throw new RuntimeException('WebP conversion requires PHP GD (with WebP) or Imagick extension.');
        }

        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($sourcePath),
            'image/png'  => @imagecreatefrompng($sourcePath),
            'image/gif'  => @imagecreatefromgif($sourcePath),
            'image/webp' => @imagecreatefromwebp($sourcePath),
            default      => false,
        };

        if ($src === false) {
            throw new RuntimeException('Failed to decode uploaded image.');
        }

        // Normalize JPEG orientation from EXIF before discarding EXIF completely
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($sourcePath);
            $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
            $src = self::applyGdOrientation($src, $orientation);
        }

        $width = imagesx($src);
        $height = imagesy($src);

        // Copy raw pixels onto a brand-new truecolor canvas (strips all metadata & polyglots)
        $canvas = imagecreatetruecolor($width, $height);
        if ($canvas === false) {
            throw new RuntimeException('Failed to allocate image canvas.');
        }

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $width, $height, $transparent);
        imagecopy($canvas, $src, 0, 0, 0, 0, $width, $height);

        if (!imagewebp($canvas, $destPath, self::WEBP_QUALITY)) {
            throw new RuntimeException('Failed to encode WebP image.');
        }

        return [$width, $height];
    }

    private static function applyGdOrientation(\GdImage $image, int $orientation): \GdImage
    {
        return match ($orientation) {
            3 => imagerotate($image, 180, 0) ?: $image,
            6 => imagerotate($image, -90, 0) ?: $image,
            8 => imagerotate($image, 90, 0) ?: $image,
            default => $image,
        };
    }

    private static function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Uploaded file exceeds size limit.',
            UPLOAD_ERR_PARTIAL => 'File upload was interrupted.',
            UPLOAD_ERR_NO_FILE => 'Please select an image to upload.',
            default            => 'File upload failed.',
        };
    }
}
