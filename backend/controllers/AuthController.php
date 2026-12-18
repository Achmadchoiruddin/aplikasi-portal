<?php
declare(strict_types=1);

class AuthController
{
    public function login(PDO $pdo): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }
        verify_csrf();
        $login = trim((string) ($_POST['login'] ?? $_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $user = $login !== '' && strlen($login) <= 190
            ? (new User($pdo))->findByLogin($login)
            : null;

        if (!$user || !(bool) $user['is_active'] || !password_verify($password, $user['password'])) {
            flash('error', 'Email atau kata sandi tidak sesuai.');
            return;
        }

        session_regenerate_id(true);
        $_SESSION['admin'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        log_activity($pdo, (int) $user['id'], 'login', 'Administrator masuk.');
        redirect('/portal-kua-cigeulis/admin/dashboard.php');
    }

    public function logout(PDO $pdo): void
    {
        verify_csrf();
        $admin = authenticated_admin();
        if ($admin) {
            log_activity($pdo, (int) $admin['id'], 'logout', 'Administrator keluar.');
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        redirect('/portal-kua-cigeulis/admin/login.php');
    }
}
