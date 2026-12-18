<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use Portal\Backend\Auth\AuthController;
use Portal\Core\ActivityLogger;
use Portal\Core\Csrf;
use Portal\Core\Database;
use Portal\Core\HttpException;
use Portal\Core\Session;

Session::start();
$config = require PORTAL_ROOT . '/config/app.php';
$baseUrl = rtrim($config['base_url'], '/');
$pdo = Database::connection();
$logoPath = (new \Portal\Models\Setting($pdo))->get('portal_logo');
$loginLogo = is_string($logoPath)
    && preg_match('/^settings\/([a-f0-9]{32}\.(?:jpg|png|webp))$/i', $logoPath, $logoMatch)
    ? $baseUrl . '/uploads/settings/' . rawurlencode($logoMatch[1])
    : '';
$error = null;

if (Session::user() !== null) {
    header('Location: ' . $baseUrl . '/admin/dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $token = is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null;
        $login = trim((string) ($_POST['login'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
        $databaseNow = new DateTimeImmutable((string) $pdo->query('SELECT CURRENT_TIMESTAMP')->fetchColumn());
        $cutoff = $databaseNow->modify('-15 minutes')->format('Y-m-d H:i:s');
        $attempts = $pdo->prepare(
            "SELECT COUNT(*) FROM activity_logs
             WHERE activity = 'login_failed' AND ip_address = ?
               AND created_at >= ?"
        );
        $attempts->execute([$ip, $cutoff]);

        if ((int) $attempts->fetchColumn() >= 5) {
            $error = 'Terlalu banyak percobaan masuk. Coba kembali dalam 15 menit.';
        } else {
            (new AuthController($pdo))->login($login, $password, $token);
            header('Location: ' . $baseUrl . '/admin/dashboard.php');
            exit;
        }
    } catch (HttpException $exception) {
        if ($exception->statusCode === 401) {
            ActivityLogger::record($pdo, null, 'login_failed', 'Login gagal.');
            $error = 'Username/email atau kata sandi tidak sesuai.';
        } elseif ($exception->statusCode === 419) {
            $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman.';
        } else {
            throw $exception;
        }
    } catch (InvalidArgumentException $exception) {
        ActivityLogger::record($pdo, null, 'login_failed', 'Login gagal.');
        $error = 'Username/email atau kata sandi tidak sesuai.';
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Admin | Portal KUA Cigeulis</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/admin/assets/admin.css" rel="stylesheet">
</head>
<body class="login-page">
    <main class="login-card">
        <?php if ($loginLogo): ?>
            <img class="admin-brand-logo admin-brand-logo-login" src="<?= htmlspecialchars($loginLogo, ENT_QUOTES, 'UTF-8') ?>" alt="Logo Kementerian Agama Republik Indonesia">
        <?php else: ?>
            <div class="brand-mark"><i class="bi bi-moon-stars-fill"></i></div>
        <?php endif; ?>
        <p class="eyebrow mb-2">Portal Gateway KUA Cigeulis</p>
        <h1 class="h3 fw-bold mb-2">Masuk administrator</h1>
        <p class="text-secondary mb-4">Gunakan akun petugas yang telah dibuat untuk mengelola portal.</p>
        <?php if ($error !== null): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php endif; ?>
        <form method="post" autocomplete="on">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
            <div class="mb-3">
                <label class="form-label" for="login">Username atau email</label>
                <input class="form-control form-control-lg" id="login" name="login" maxlength="190" required autocomplete="username" value="<?= htmlspecialchars((string) ($_POST['login'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Kata sandi</label>
                <div class="input-group input-group-lg">
                    <input class="form-control" id="password" name="password" type="password" required autocomplete="current-password">
                    <button class="btn btn-outline-secondary" type="button" data-password-toggle aria-label="Tampilkan kata sandi"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            <button class="btn btn-forest btn-lg w-100" type="submit"><i class="bi bi-box-arrow-in-right me-2"></i>Masuk</button>
        </form>
        <a class="small text-decoration-none d-inline-block mt-4" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/">Kembali ke portal publik</a>
    </main>
    <script src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/admin/assets/admin.js"></script>
</body>
</html>
