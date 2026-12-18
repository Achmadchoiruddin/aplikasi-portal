<?php
declare(strict_types=1);

namespace Portal\Models;

use InvalidArgumentException;
use PDO;

final class User extends BaseModel
{
    private const FIELDS = ['name', 'username', 'email', 'password', 'role', 'is_active'];

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
    }

    public function countAll(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public function findByLogin(string $login): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name, username, email, password, role, is_active, last_login '
            . 'FROM users WHERE username = ? OR email = ? LIMIT 1'
        );
        $statement->execute([$login, $login]);
        $user = $statement->fetch();
        return $user ?: null;
    }

    public function findById(int $id): ?array
    {
        return $this->getById('users', $id);
    }

    public function create(array $data): int
    {
        if (!isset($data['password']) || !is_string($data['password'])) {
            throw new InvalidArgumentException('A plaintext password is required for account creation.');
        }
        $data['password'] = self::hashPassword($data['password']);
        return $this->insert('users', self::FIELDS, $data);
    }

    public function updatePassword(int $id, string $password): bool
    {
        return $this->updateById('users', ['password'], $id, ['password' => self::hashPassword($password)]);
    }

    public function setActive(int $id, bool $isActive): bool
    {
        return $this->updateById('users', ['is_active'], $id, ['is_active' => (int) $isActive]);
    }

    public function updateLastLogin(int $id): void
    {
        $statement = $this->pdo->prepare('UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = ?');
        $statement->execute([$id]);
    }

    public function list(int $page, int $limit): array
    {
        $total = (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $statement = $this->pdo->prepare(
            'SELECT id, name, username, email, role, is_active, last_login, created_at, updated_at '
            . 'FROM users ORDER BY id DESC LIMIT ? OFFSET ?'
        );
        $statement->bindValue(1, $limit, PDO::PARAM_INT);
        $statement->bindValue(2, ($page - 1) * $limit, PDO::PARAM_INT);
        $statement->execute();
        return [
            'items' => $statement->fetchAll(),
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => (int) ceil($total / $limit),
        ];
    }

    private static function hashPassword(string $password): string
    {
        if (strlen($password) < 12 || strlen($password) > 72) {
            throw new InvalidArgumentException('Password must contain 12 to 72 bytes.');
        }
        if (
            !preg_match('/[a-z]/', $password)
            || !preg_match('/[A-Z]/', $password)
            || !preg_match('/[0-9]/', $password)
        ) {
            throw new InvalidArgumentException('Password must include lowercase, uppercase, and numeric characters.');
        }
        return password_hash($password, PASSWORD_DEFAULT);
    }
}
