<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use Portal\Backend\Auth\AuthController;
use Portal\Core\Database;
use Portal\Core\HttpException;
use Portal\Core\Session;

Session::start();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Metode tidak diizinkan.');
}

try {
    (new AuthController(Database::connection()))->logout(
        is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null
    );
    $config = require PORTAL_ROOT . '/config/app.php';
    header('Location: ' . rtrim($config['base_url'], '/') . '/admin/login.php');
    exit;
} catch (HttpException $exception) {
    http_response_code($exception->statusCode);
    exit($exception->statusCode === 419 ? 'Token keamanan kedaluwarsa. Muat ulang halaman.' : 'Sesi tidak dapat ditutup.');
}
