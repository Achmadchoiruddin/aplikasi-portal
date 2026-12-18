<?php
declare(strict_types=1);

namespace Portal\Backend\Auth;

use PDO;
use Portal\Core\Session;
use Portal\Models\User;
use Portal\Core\HttpException;

final class AuthMiddleware
{
    public static function requireRole(PDO $pdo, array $roles = ['admin', 'editor']): array
    {
        $sessionUser = Session::user();
        if (!$sessionUser || !isset($sessionUser['id'])) {
            throw new HttpException(401, 'Authentication required.');
        }

        $user = (new User($pdo))->findById((int) $sessionUser['id']);
        if (!$user || !(bool) $user['is_active'] || !in_array($user['role'], $roles, true)) {
            Session::destroy();
            throw new HttpException(403, 'Access denied.');
        }

        $safeUser = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        Session::setUser($safeUser);
        return $safeUser;
    }

    public static function current(): ?array
    {
        return Session::user();
    }
}
