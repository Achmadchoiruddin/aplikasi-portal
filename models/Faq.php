<?php
declare(strict_types=1);

namespace Portal\Models;

use PDO;

final class Faq extends BaseModel
{
    private const FIELDS = ['question', 'answer', 'sort_order', 'is_active'];

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
    }

    public function create(array $data): int
    {
        return $this->insert('faqs', self::FIELDS, $data);
    }

    public function find(int $id): ?array
    {
        return $this->getById('faqs', $id);
    }

    public function update(int $id, array $data): bool
    {
        return $this->updateById('faqs', self::FIELDS, $id, $data);
    }

    public function list(array $pagination, bool $publicOnly = false): array
    {
        $where = $publicOnly ? 'is_active = 1' : '1 = 1';
        return $this->paginate('faqs', $where, [], 'sort_order ASC, id ASC', $pagination);
    }

    public function delete(int $id): bool
    {
        return $this->deleteById('faqs', $id);
    }
}
