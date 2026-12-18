<?php
declare(strict_types=1);

namespace Portal\Core;

use PDO;

final class ActivityLogger
{
    public static function record(PDO $pdo, ?int $userId, string $activity, ?string $description = null): void
    {
        $statement = $pdo->prepare(
            'INSERT INTO activity_logs (user_id, activity, description, ip_address) VALUES (?, ?, ?, ?)'
        );
        $statement->execute([
            $userId,
            $activity,
            $description === null ? null : \Portal\Helpers\textSlice($description, 255),
            substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
        ]);
    }
}
