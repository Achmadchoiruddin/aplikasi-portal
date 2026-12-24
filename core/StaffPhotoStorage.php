<?php
declare(strict_types=1);

namespace Portal\Core;

use InvalidArgumentException;
use RuntimeException;

final class StaffPhotoStorage
{
    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public static function store(array $file): string
    {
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
            throw new InvalidArgumentException('Foto petugas bukan file upload yang valid.');
        }

        $config = require PORTAL_ROOT . '/config/app.php';
        $size = (int) $file['size'];
        if ($size < 1 || $size > $config['max_upload_bytes']) {
            throw new InvalidArgumentException('Ukuran foto petugas melebihi batas 5 MB.');
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $image = @getimagesize($file['tmp_name']);
        if (
            !isset(self::TYPES[$mime])
            || !Upload::isSupportedImage($mime, $extension)
            || $image === false
        ) {
            throw new InvalidArgumentException('Format foto harus JPG/JPEG, PNG, atau WEBP yang valid.');
        }

        $directory = PORTAL_ROOT . DIRECTORY_SEPARATOR . 'frontend'
            . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images'
            . DIRECTORY_SEPARATOR . 'petugas';
        if (!is_dir($directory)) {
            throw new RuntimeException('Folder foto petugas tidak tersedia.');
        }

        $filename = 'petugas-' . bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime];
        $destination = $directory . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('Foto petugas gagal disimpan.');
        }
        chmod($destination, 0644);
        return $filename;
    }

    public static function delete(?string $filename): void
    {
        if ($filename === null || $filename === '') {
            return;
        }
        if (!preg_match('/^petugas-[a-f0-9]{32}\.(jpg|png|webp)$/', $filename)) {
            throw new InvalidArgumentException('Nama file foto petugas tidak valid.');
        }

        $directory = PORTAL_ROOT . DIRECTORY_SEPARATOR . 'frontend'
            . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images'
            . DIRECTORY_SEPARATOR . 'petugas';
        $root = realpath($directory);
        $path = realpath($directory . DIRECTORY_SEPARATOR . $filename);
        if ($path === false) {
            return;
        }
        if (
            $root === false
            || !is_file($path)
            || is_link($directory . DIRECTORY_SEPARATOR . $filename)
            || !str_starts_with($path, $root . DIRECTORY_SEPARATOR)
        ) {
            throw new RuntimeException('File foto petugas berada di luar folder yang diizinkan.');
        }
        if (!unlink($path)) {
            throw new RuntimeException('Foto petugas gagal dihapus.');
        }
    }

    private static function uploadError(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran foto petugas melebihi batas server.',
            UPLOAD_ERR_PARTIAL => 'Upload foto petugas tidak selesai.',
            UPLOAD_ERR_NO_FILE => 'Tidak ada foto yang diunggah.',
            default => 'Upload foto petugas gagal.',
        };
    }
}
