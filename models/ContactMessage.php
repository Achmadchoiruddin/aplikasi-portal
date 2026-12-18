<?php
declare(strict_types=1);

namespace Portal\Models;

use PDO;

final class ContactMessage extends BaseModel
{
    private const FIELDS = [
        'name', 'email', 'phone', 'subject', 'message', 'ip_address', 'status',
    ];

    public function create(array $data): int
    {
        return $this->insert('contact_messages', self::FIELDS, $data);
    }

    public function countByIpSince(string $ipAddress, string $since): int
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM contact_messages WHERE ip_address = ? AND created_at >= ?'
        );
        $statement->execute([$ipAddress, $since]);
        return (int) $statement->fetchColumn();
    }

    public function list(int $page, int $limit, string $status = ''): array
    {
        $where = '1 = 1';
        $params = [];
        if (in_array($status, ['new', 'read'], true)) {
            $where .= ' AND status = ?';
            $params[] = $status;
        }
        $count = $this->pdo->prepare("SELECT COUNT(*) FROM contact_messages WHERE {$where}");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $statement = $this->pdo->prepare(
            "SELECT id, name, email, phone, subject, message, ip_address, status, created_at, read_at
             FROM contact_messages WHERE {$where}
             ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?"
        );
        foreach ($params as $index => $param) {
            $statement->bindValue($index + 1, $param);
        }
        $statement->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
        $statement->bindValue(count($params) + 2, ($page - 1) * $limit, PDO::PARAM_INT);
        $statement->execute();
        return [
            'items' => $statement->fetchAll(),
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => (int) ceil($total / $limit),
        ];
    }

    public function countStatus(string $status): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM contact_messages WHERE status = ?');
        $statement->execute([$status]);
        return (int) $statement->fetchColumn();
    }

    public function markRead(int $id): bool
    {
        $statement = $this->pdo->prepare(
            "UPDATE contact_messages SET status = 'read', read_at = CURRENT_TIMESTAMP WHERE id = ?"
        );
        $statement->execute([$id]);
        return $statement->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        return $this->deleteById('contact_messages', $id);
    }
}
