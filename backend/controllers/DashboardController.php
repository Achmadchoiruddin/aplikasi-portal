<?php
declare(strict_types=1);

class DashboardController
{
    public function summary(PDO $pdo): array
    {
        $tables = ['services', 'news', 'education', 'documentation_albums', 'faqs'];
        $summary = [];
        foreach ($tables as $table) {
            $summary[$table] = (int) $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
        }
        $summary['users'] = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        $summary['recent_activity'] = $pdo->query(
            'SELECT a.*, u.name AS user_name FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC, a.id DESC LIMIT 8'
        )->fetchAll();
        return $summary;
    }
}
