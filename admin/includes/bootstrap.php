<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use Portal\Backend\Auth\AuthMiddleware;
use Portal\Core\Csrf;
use Portal\Core\Database;
use Portal\Core\HttpException;
use Portal\Core\Session;

Session::start();

function admin_db(): PDO
{
    return Database::connection();
}

function admin_e(mixed $value): string
{
    return \Portal\Helpers\escape($value);
}

function admin_route(string $path = ''): string
{
    $config = require PORTAL_ROOT . '/config/app.php';
    return rtrim($config['base_url'], '/') . '/admin/' . ltrim($path, '/');
}

function admin_csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . admin_e(Csrf::token()) . '">';
}

function admin_upload_url(?string $path): string
{
    $parts = explode('/', (string) $path);
    if (
        count($parts) !== 2
        || !in_array($parts[0], ['services', 'news', 'education', 'documentation', 'settings'], true)
        || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/i', $parts[1])
    ) {
        return '';
    }
    $config = require PORTAL_ROOT . '/config/app.php';
    return rtrim($config['base_url'], '/') . '/uploads/' . rawurlencode($parts[0]) . '/' . rawurlencode($parts[1]);
}

function admin_staff_photo_url(?string $filename): string
{
    if ($filename === null || !preg_match('/^petugas-[a-f0-9]{32}\.(jpg|png|webp)$/', $filename)) {
        return '';
    }
    $path = PORTAL_ROOT . '/frontend/assets/images/petugas/' . $filename;
    if (!is_file($path) || is_link($path)) {
        return '';
    }
    $config = require PORTAL_ROOT . '/config/app.php';
    return rtrim($config['base_url'], '/') . '/frontend/assets/images/petugas/' . rawurlencode($filename);
}

function admin_flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_admin_flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['_admin_flash'][$key] ?? null;
    unset($_SESSION['_admin_flash'][$key]);
    return is_string($value) ? $value : null;
}

function admin_redirect(string $path): never
{
    header('Location: ' . admin_route($path));
    exit;
}

function admin_require_user(array $roles = ['admin', 'editor']): array
{
    try {
        return AuthMiddleware::requireRole(admin_db(), $roles);
    } catch (HttpException $exception) {
        if ($exception->statusCode === 401) {
            admin_redirect('login.php');
        }
        http_response_code($exception->statusCode);
        exit($exception->statusCode === 403 ? 'Akses ditolak.' : 'Permintaan tidak dapat diproses.');
    }
}
