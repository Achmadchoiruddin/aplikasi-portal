<?php
declare(strict_types=1);

namespace Portal\Models;

use PDO;

final class Service extends BaseModel
{
    private const FIELDS = [
        'category_id', 'name', 'slug', 'logo', 'description', 'url', 'status', 'sort_order',
    ];

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
    }

    public function create(array $data): int
    {
        return $this->insert('services', self::FIELDS, $data);
    }

    public function find(int $id): ?array
    {
        return $this->getById('services', $id);
    }

    public function update(int $id, array $data): bool
    {
        return $this->updateById('services', self::FIELDS, $id, $data);
    }

    public function list(array $filters, array $pagination, bool $publicOnly = false): array
    {
        $where = $publicOnly ? 'status = ?' : '1 = 1';
        $params = $publicOnly ? ['active'] : [];
        if (!empty($filters['category_id'])) {
            $where .= ' AND category_id = ?';
            $params[] = $filters['category_id'];
        }
        if (!empty($filters['search'])) {
            $where .= ' AND (name LIKE ? OR description LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
        }
        return $this->paginate('services', $where, $params, 'sort_order ASC, id DESC', $pagination);
    }

    public function setStatus(int $id, string $status): bool
    {
        return $this->updateById('services', ['status'], $id, ['status' => $status]);
    }

    public function allIds(): array
    {
        return array_map(
            'intval',
            $this->pdo->query('SELECT id FROM services ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN)
        );
    }

    public function reorder(array $ids): void
    {
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }
        try {
            $statement = $this->pdo->prepare('UPDATE services SET sort_order = ? WHERE id = ?');
            foreach ($ids as $position => $id) {
                $statement->execute([$position, $id]);
            }
            if ($ownsTransaction) {
                $this->pdo->commit();
            }
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function delete(int $id): bool
    {
        return $this->deleteById('services', $id);
    }
}
