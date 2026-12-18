<?php
declare(strict_types=1);

namespace Portal\Models;

use InvalidArgumentException;
use PDO;

abstract class BaseModel
{
    public function __construct(protected PDO $pdo)
    {
    }

    protected function insert(string $table, array $allowedFields, array $data): int
    {
        $values = $this->filterFields($allowedFields, $data);
        if ($values === []) {
            throw new InvalidArgumentException('No valid fields were provided.');
        }
        $columns = array_keys($values);
        $quoted = array_map(static fn(string $column): string => "`{$column}`", $columns);
        $statement = $this->pdo->prepare(
            "INSERT INTO `{$table}` (" . implode(', ', $quoted) . ') VALUES ('
            . implode(', ', array_fill(0, count($columns), '?')) . ')'
        );
        $statement->execute(array_values($values));
        return (int) $this->pdo->lastInsertId();
    }

    protected function updateById(string $table, array $allowedFields, int $id, array $data): bool
    {
        $values = $this->filterFields($allowedFields, $data);
        if ($values === []) {
            throw new InvalidArgumentException('No valid fields were provided.');
        }
        $assignments = array_map(
            static fn(string $column): string => "`{$column}` = ?",
            array_keys($values)
        );
        $statement = $this->pdo->prepare(
            "UPDATE `{$table}` SET " . implode(', ', $assignments) . ' WHERE id = ?'
        );
        $statement->execute([...array_values($values), $id]);
        return $statement->rowCount() > 0;
    }

    protected function getById(string $table, int $id): ?array
    {
        $statement = $this->pdo->prepare("SELECT * FROM `{$table}` WHERE id = ? LIMIT 1");
        $statement->execute([$id]);
        $record = $statement->fetch();
        return $record ?: null;
    }

    protected function deleteById(string $table, int $id): bool
    {
        $statement = $this->pdo->prepare("DELETE FROM `{$table}` WHERE id = ?");
        $statement->execute([$id]);
        return $statement->rowCount() > 0;
    }

    protected function paginate(
        string $table,
        string $where,
        array $parameters,
        string $orderBy,
        array $pagination
    ): array {
        $count = $this->pdo->prepare("SELECT COUNT(*) FROM `{$table}` WHERE {$where}");
        $count->execute($parameters);
        $total = (int) $count->fetchColumn();

        $statement = $this->pdo->prepare(
            "SELECT * FROM `{$table}` WHERE {$where} ORDER BY {$orderBy} LIMIT ? OFFSET ?"
        );
        foreach ($parameters as $index => $parameter) {
            $statement->bindValue($index + 1, $parameter);
        }
        $statement->bindValue(count($parameters) + 1, $pagination['limit'], PDO::PARAM_INT);
        $statement->bindValue(count($parameters) + 2, $pagination['offset'], PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => $statement->fetchAll(),
            'total' => $total,
            'page' => $pagination['page'],
            'limit' => $pagination['limit'],
            'pages' => (int) ceil($total / $pagination['limit']),
        ];
    }

    private function filterFields(array $allowedFields, array $data): array
    {
        $values = [];
        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) {
                $values[$field] = $data[$field];
            }
        }
        return $values;
    }
}
