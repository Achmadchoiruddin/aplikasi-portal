<?php
declare(strict_types=1);

class User
{
    public function __construct(private PDO $pdo)
    {
    }

    public function findByLogin(string $login): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name, username, email, password, role, is_active FROM users WHERE username = ? OR email = ? LIMIT 1'
        );
        $statement->execute([$login, $login]);
        $user = $statement->fetch();
        return $user ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        return $this->findByLogin($email);
    }
}
