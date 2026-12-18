<?php
declare(strict_types=1);

namespace Portal\Backend\Auth;

use InvalidArgumentException;
use PDO;
use Portal\Core\ActivityLogger;
use Portal\Core\Controller;
use Portal\Core\Csrf;
use Portal\Core\Session;
use Portal\Core\Validator;
use Portal\Models\User;
use Portal\Core\HttpException;

final class AuthController extends Controller
{
    public function login(string $login, string $password, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $login = trim($login);
        if ($login === '' || strlen($login) > 190 || $password === '' || strlen($password) > 72) {
            throw new InvalidArgumentException('Username/email or password is invalid.');
        }

        $users = new User($this->pdo);
        $user = $users->findByLogin($login);
        if (!$user || !(bool) $user['is_active'] || !password_verify($password, $user['password'])) {
            throw new HttpException(401, 'Invalid username/email or password.');
        }

        $this->pdo->beginTransaction();
        try {
            $users->updateLastLogin((int) $user['id']);
            ActivityLogger::record($this->pdo, (int) $user['id'], 'login', 'User signed in.');
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }

        Session::regenerate();
        unset($_SESSION['portal_csrf']);
        $safeUser = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        Session::setUser($safeUser);
        return $this->ok($safeUser, 'Login successful.');
    }

    public function logout(?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = AuthMiddleware::requireRole($this->pdo);
        ActivityLogger::record($this->pdo, (int) $user['id'], 'logout', 'User signed out.');
        Session::destroy();
        return $this->ok(null, 'Logout successful.');
    }

    public function changePassword(array $input, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = AuthMiddleware::requireRole($this->pdo);
        $current = (string) ($input['current_password'] ?? '');
        $newPassword = (string) ($input['new_password'] ?? '');
        $confirm = (string) ($input['confirm_password'] ?? '');

        if (strlen($newPassword) < 12 || strlen($newPassword) > 72) {
            throw new InvalidArgumentException('Password must contain 12 to 72 bytes.');
        }
        if (
            !preg_match('/[a-z]/', $newPassword)
            || !preg_match('/[A-Z]/', $newPassword)
            || !preg_match('/[0-9]/', $newPassword)
        ) {
            throw new InvalidArgumentException('Password must include lowercase, uppercase, and numeric characters.');
        }
        if (!hash_equals($newPassword, $confirm)) {
            throw new InvalidArgumentException('Password confirmation does not match.');
        }

        $users = new User($this->pdo);
        $record = $users->findById((int) $user['id']);
        if (!$record || !password_verify($current, $record['password'])) {
            throw new HttpException(401, 'Current password is incorrect.');
        }
        $this->pdo->beginTransaction();
        try {
            $users->updatePassword((int) $user['id'], $newPassword);
            ActivityLogger::record($this->pdo, (int) $user['id'], 'change_password');
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        Session::regenerate();
        unset($_SESSION['portal_csrf']);
        return $this->ok(null, 'Password changed successfully.');
    }

    public function setAccountStatus(mixed $targetUserId, mixed $isActive, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $actor = AuthMiddleware::requireRole($this->pdo, ['admin']);
        $targetUserId = Validator::positiveInt($targetUserId);
        $isActive = Validator::boolean(['is_active' => $isActive], 'is_active');
        if ($targetUserId === (int) $actor['id'] && !$isActive) {
            throw new InvalidArgumentException('You cannot deactivate your own account.');
        }

        $users = new User($this->pdo);
        if (!$users->findById($targetUserId)) {
            throw new InvalidArgumentException('User not found.');
        }
        $this->pdo->beginTransaction();
        try {
            $users->setActive($targetUserId, $isActive);
            ActivityLogger::record(
                $this->pdo,
                (int) $actor['id'],
                $isActive ? 'activate_user' : 'deactivate_user',
                'Target user ID ' . $targetUserId
            );
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        return $this->ok(['id' => $targetUserId, 'is_active' => $isActive], 'Account status updated.');
    }

    public function users(array $query, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $this->authorize(['admin']);
        $page = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $limit = filter_var($query['limit'] ?? 20, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($page === false || $limit === false || $page > 1000000000) {
            throw new InvalidArgumentException('Invalid pagination values.');
        }
        $result = (new User($this->pdo))->list($page, min($limit, 100));
        return $this->ok($result['items'], null, [
            'pagination' => [
                'page' => $result['page'],
                'limit' => $result['limit'],
                'total' => $result['total'],
                'pages' => $result['pages'],
            ],
        ]);
    }
}
