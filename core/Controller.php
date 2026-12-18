<?php
declare(strict_types=1);

namespace Portal\Core;

use PDO;
use Portal\Backend\Auth\AuthMiddleware;
use InvalidArgumentException;

abstract class Controller
{
    public function __construct(protected PDO $pdo)
    {
    }

    protected function authorize(array $roles = ['admin', 'editor']): array
    {
        return AuthMiddleware::requireRole($this->pdo, $roles);
    }

    protected function audit(array $user, string $activity, ?string $description = null): void
    {
        ActivityLogger::record($this->pdo, (int) $user['id'], $activity, $description);
    }

    protected function uniqueSlug(string $table, string $value, ?int $exceptId = null): string
    {
        $allowedTables = ['services', 'news', 'education', 'documentation_albums', 'categories'];
        if (!in_array($table, $allowedTables, true)) {
            throw new InvalidArgumentException('Unsupported slug table.');
        }

        $base = \Portal\Helpers\slugify($value);
        $candidate = $base;
        $suffix = 2;
        while (true) {
            $sql = "SELECT 1 FROM `{$table}` WHERE slug = ?";
            $params = [$candidate];
            if ($exceptId !== null) {
                $sql .= ' AND id <> ?';
                $params[] = $exceptId;
            }
            $statement = $this->pdo->prepare($sql . ' LIMIT 1');
            $statement->execute($params);
            if (!$statement->fetchColumn()) {
                return $candidate;
            }
            $candidate = $base . '-' . $suffix++;
        }
    }

    protected function ok(mixed $data = null, ?string $message = null, array $meta = []): array
    {
        return Response::success($data, $message, $meta);
    }
}
