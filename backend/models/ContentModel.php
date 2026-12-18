<?php
declare(strict_types=1);

class ContentModel
{
    public function __construct(
        protected PDO $pdo,
        protected string $table,
        protected array $fields
    ) {
        if (!preg_match('/^[a-z_]+$/', $table)) {
            throw new InvalidArgumentException('Nama tabel tidak valid.');
        }
    }

    public function all(bool $publishedOnly = false): array
    {
        $sql = "SELECT * FROM `{$this->table}`";
        if ($publishedOnly && $this->table === 'services') {
            $sql .= " WHERE status = 'active'";
        } elseif ($publishedOnly && in_array('is_active', $this->fields, true)) {
            $sql .= ' WHERE is_active = 1';
        } elseif ($publishedOnly && in_array('status', $this->fields, true)) {
            $sql .= " WHERE status = 'published'";
        }
        $sql .= ' ORDER BY id DESC';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE id = ?");
        $statement->execute([$id]);
        $row = $statement->fetch();
        return $row ?: null;
    }

    public function save(array $data, ?int $id = null): int
    {
        $values = [];
        foreach ($this->fields as $field) {
            if (array_key_exists($field, $data)) {
                $values[$field] = $data[$field];
            }
        }
        if (!$values) {
            throw new InvalidArgumentException('Tidak ada data yang dapat disimpan.');
        }

        if ($id === null) {
            $columns = array_keys($values);
            $quoted = array_map(static fn(string $column): string => "`{$column}`", $columns);
            $sql = 'INSERT INTO `' . $this->table . '` (' . implode(', ', $quoted) . ') VALUES ('
                . implode(', ', array_fill(0, count($columns), '?')) . ')';
            $statement = $this->pdo->prepare($sql);
            $statement->execute(array_values($values));
            return (int) $this->pdo->lastInsertId();
        }

        $assignments = array_map(static fn(string $column): string => "`{$column}` = ?", array_keys($values));
        $statement = $this->pdo->prepare(
            'UPDATE `' . $this->table . '` SET ' . implode(', ', $assignments) . ' WHERE id = ?'
        );
        $statement->execute([...array_values($values), $id]);
        return $id;
    }

    public function delete(int $id): void
    {
        $statement = $this->pdo->prepare("DELETE FROM `{$this->table}` WHERE id = ?");
        $statement->execute([$id]);
    }
}
