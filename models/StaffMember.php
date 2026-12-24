<?php
declare(strict_types=1);

namespace Portal\Models;

use PDO;

final class StaffMember extends BaseModel
{
    private const FIELDS = ['name', 'position', 'description', 'photo', 'status', 'sort_order'];

    public function create(array $data): int
    {
        return $this->insert('staff_members', self::FIELDS, $data);
    }

    public function find(int $id): ?array
    {
        return $this->getById('staff_members', $id);
    }

    public function update(int $id, array $data): bool
    {
        return $this->updateById('staff_members', self::FIELDS, $id, $data);
    }

    public function list(): array
    {
        $statement = $this->pdo->query(
            'SELECT * FROM staff_members ORDER BY sort_order ASC, id ASC'
        );
        return $statement->fetchAll();
    }

    public function publicList(): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM staff_members WHERE status = ? ORDER BY sort_order ASC, id ASC LIMIT 12'
        );
        $statement->execute(['active']);
        return $statement->fetchAll();
    }

    public function delete(int $id): bool
    {
        return $this->deleteById('staff_members', $id);
    }
}
