<?php
declare(strict_types=1);

namespace Portal\Core;

use InvalidArgumentException;
use RuntimeException;

final class Upload
{
    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public static function isSupportedImage(string $mime, string $extension): bool
    {
        return match ($mime) {
            'image/jpeg' => in_array(strtolower($extension), ['jpg', 'jpeg'], true),
            'image/png' => strtolower($extension) === 'png',
            'image/webp' => strtolower($extension) === 'webp',
            default => false,
        };
    }

    public static function store(array $file, string $category, ?int $maxBytes = null): string
    {
        $config = require PORTAL_ROOT . '/config/app.php';
        if (!in_array($category, ['services', 'news', 'education', 'documentation', 'settings'], true)) {
            throw new InvalidArgumentException('Invalid upload category.');
        }
        if (!isset($file['error']) || !is_int($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException(self::uploadError((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)));
        }
        if (
            !isset($file['tmp_name'], $file['size'], $file['name'])
            || !is_string($file['tmp_name'])
            || !is_string($file['name'])
            || !is_numeric($file['size'])
            || !is_uploaded_file($file['tmp_name'])
        ) {
            throw new InvalidArgumentException('Upload source is not a valid HTTP upload.');
        }

        $limit = $maxBytes ?? ($category === 'documentation'
            ? $config['max_documentation_upload_bytes']
            : $config['max_upload_bytes']);
        if ((int) $file['size'] < 1 || (int) $file['size'] > $limit) {
            throw new InvalidArgumentException('Uploaded image exceeds the allowed size.');
        }

        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        if (!isset(self::TYPES[$mime]) || !self::isSupportedImage($mime, $extension) || @getimagesize($file['tmp_name']) === false) {
            throw new InvalidArgumentException('Format foto tidak valid. Unggah file JPG/JPEG, PNG, atau WEBP.');
        }

        $directory = $config['upload_root'] . DIRECTORY_SEPARATOR . $category;
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Upload directory could not be created.');
        }
        $filename = bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime];
        $destination = $directory . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('Uploaded image could not be stored.');
        }
        chmod($destination, 0644);
        return $category . '/' . $filename;
    }

    public static function storeMany(array $files, string $category, ?int $maxFiles = null): array
    {
        $config = require PORTAL_ROOT . '/config/app.php';
        if (!isset($files['name'], $files['tmp_name'], $files['error'], $files['size'])
            || !is_array($files['name'])
            || !is_array($files['tmp_name'])
            || !is_array($files['error'])
            || !is_array($files['size'])) {
            throw new InvalidArgumentException('Invalid multi-file upload data.');
        }
        $count = count($files['name']);
        if (count($files['tmp_name']) !== $count || count($files['error']) !== $count || count($files['size']) !== $count) {
            throw new InvalidArgumentException('Incomplete multi-file upload data.');
        }
        $maxFiles ??= $config['max_documentation_photos'];
        if ($count < 1 || $count > $maxFiles) {
            throw new InvalidArgumentException("Select between 1 and {$maxFiles} images.");
        }

        $stored = [];
        try {
            for ($index = 0; $index < $count; $index++) {
                $stored[] = self::store([
                    'name' => $files['name'][$index] ?? '',
                    'type' => $files['type'][$index] ?? '',
                    'tmp_name' => $files['tmp_name'][$index] ?? '',
                    'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $files['size'][$index] ?? 0,
                ], $category);
            }
        } catch (\Throwable $exception) {
            foreach ($stored as $path) {
                self::delete($path);
            }
            throw $exception;
        }
        return $stored;
    }

    public static function delete(?string $relativePath): void
    {
        if ($relativePath === null || $relativePath === '') {
            return;
        }
        $config = require PORTAL_ROOT . '/config/app.php';
        if (
            str_contains($relativePath, "\0")
            || str_contains($relativePath, '..')
            || str_starts_with($relativePath, '/')
            || str_contains($relativePath, '\\')
        ) {
            throw new InvalidArgumentException('Unsafe stored upload path.');
        }

        $root = realpath($config['upload_root']);
        $path = realpath($config['upload_root'] . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
        if ($path === false) {
            return;
        }
        if ($root === false || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path)) {
            throw new RuntimeException('Stored upload path is outside the upload directory.');
        }
        if (!unlink($path)) {
            throw new RuntimeException('Stored upload could not be deleted.');
        }
    }

    private static function uploadError(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Uploaded image exceeds the server limit.',
            UPLOAD_ERR_PARTIAL => 'Image upload was incomplete.',
            UPLOAD_ERR_NO_FILE => 'No image was uploaded.',
            default => 'Image upload failed.',
        };
    }
}
