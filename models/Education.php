<?php
declare(strict_types=1);

namespace Portal\Models;

use PDO;

final class Education extends BaseModel
{
    private const FIELDS = [
        'category_id', 'title', 'slug', 'thumbnail', 'summary', 'content',
        'source_reference', 'author_id', 'status', 'published_at',
    ];

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
    }

    public function create(array $data): int
    {
        return $this->insert('education', self::FIELDS, $data);
    }

    public function find(int $id): ?array
    {
        return $this->getById('education', $id);
    }

    public function update(int $id, array $data): bool
    {
        return $this->updateById('education', self::FIELDS, $id, $data);
    }

    public function list(array $filters, array $pagination, bool $publicOnly = false): array
    {
        $where = $publicOnly
            ? "status = 'published' AND published_at IS NOT NULL AND published_at <= CURRENT_TIMESTAMP"
            : '1 = 1';
        $params = [];
        if (!empty($filters['category_id'])) {
            $where .= ' AND category_id = ?';
            $params[] = $filters['category_id'];
        }
        if (!empty($filters['status']) && !$publicOnly) {
            $where .= ' AND status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $where .= ' AND (title LIKE ? OR summary LIKE ? OR content LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            array_push($params, $term, $term, $term);
        }
        return $this->paginate('education', $where, $params, 'published_at DESC, id DESC', $pagination);
    }

    public function delete(int $id): bool
    {
        return $this->deleteById('education', $id);
    }
}
