<?php
declare(strict_types=1);

namespace Portal\Models;

use PDO;

final class Setting extends BaseModel
{
    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
    }

    public function all(): array
    {
        $rows = $this->pdo->query('SELECT setting_key, setting_value, updated_at FROM settings ORDER BY setting_key')->fetchAll();
        $settings = [];
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        return $settings;
    }

    public function get(string $key): ?string
    {
        $statement = $this->pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
        $statement->execute([$key]);
        $value = $statement->fetchColumn();
        return $value === false ? null : (string) $value;
    }

    public function set(string $key, string $value): void
    {
        $exists = $this->pdo->prepare('SELECT 1 FROM settings WHERE setting_key = ? LIMIT 1');
        $exists->execute([$key]);
        if ($exists->fetchColumn()) {
            $statement = $this->pdo->prepare('UPDATE settings SET setting_value = ? WHERE setting_key = ?');
            $statement->execute([$value, $key]);
            return;
        }
        $statement = $this->pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)');
        $statement->execute([$key, $value]);
    }

    public function delete(string $key): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM settings WHERE setting_key = ?');
        $statement->execute([$key]);
        return $statement->rowCount() > 0;
    }
}
