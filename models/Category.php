<?php
declare(strict_types=1);

namespace Portal\Models;

use PDO;

final class Category extends BaseModel
{
    private const FIELDS = ['name', 'slug', 'type', 'description'];

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
    }

    public function create(array $data): int
    {
        return $this->insert('categories', self::FIELDS, $data);
    }

    public function find(int $id): ?array
    {
        return $this->getById('categories', $id);
    }

    public function update(int $id, array $data): bool
    {
        return $this->updateById('categories', self::FIELDS, $id, $data);
    }

    public function list(string $type, string $search, array $pagination): array
    {
        $where = 'type = ?';
        $params = [$type];
        if ($search !== '') {
            $where .= ' AND (name LIKE ? OR description LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }
        return $this->paginate('categories', $where, $params, 'name ASC, id ASC', $pagination);
    }

    public function isType(int $id, string $type): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM categories WHERE id = ? AND type = ? LIMIT 1');
        $statement->execute([$id, $type]);
        return (bool) $statement->fetchColumn();
    }

    public function usageCount(int $id): int
    {
        $count = 0;
        foreach (['services', 'news', 'education', 'documentation_albums'] as $table) {
            $statement = $this->pdo->prepare("SELECT COUNT(*) FROM `{$table}` WHERE category_id = ?");
            $statement->execute([$id]);
            $count += (int) $statement->fetchColumn();
        }
        return $count;
    }

    public function delete(int $id): bool
    {
        return $this->deleteById('categories', $id);
    }
}
