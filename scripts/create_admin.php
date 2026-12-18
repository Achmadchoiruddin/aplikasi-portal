<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/bootstrap.php';

use Portal\Core\ActivityLogger;
use Portal\Core\Database;
use Portal\Models\User;

function requiredEnvironmentValue(string $key): string
{
    $value = getenv($key);
    if ($value === false || trim($value) === '') {
        throw new RuntimeException("Set {$key} in the current shell before running this script.");
    }
    return trim($value);
}

try {
    $name = requiredEnvironmentValue('PORTAL_ADMIN_NAME');
    $username = requiredEnvironmentValue('PORTAL_ADMIN_USERNAME');
    $email = requiredEnvironmentValue('PORTAL_ADMIN_EMAIL');
    $password = requiredEnvironmentValue('PORTAL_ADMIN_PASSWORD');
    $confirmation = requiredEnvironmentValue('PORTAL_ADMIN_PASSWORD_CONFIRM');

    if (strlen($name) > 120 || strlen($username) > 60 || !preg_match('/^[a-zA-Z0-9._-]{3,60}$/', $username)) {
        throw new InvalidArgumentException('Name or username is invalid.');
    }
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190) {
        throw new InvalidArgumentException('Email address is invalid.');
    }
    if (strlen($password) < 12 || strlen($password) > 72) {
        throw new InvalidArgumentException('Admin password must contain 12 to 72 bytes.');
    }
    if (
        !preg_match('/[a-z]/', $password)
        || !preg_match('/[A-Z]/', $password)
        || !preg_match('/[0-9]/', $password)
    ) {
        throw new InvalidArgumentException('Password must include lowercase, uppercase, and numeric characters.');
    }
    if (!hash_equals($password, $confirmation)) {
        throw new InvalidArgumentException('Password confirmation does not match.');
    }

    $pdo = Database::connection();
    $lock = $pdo->query("SELECT GET_LOCK('portal_kua_initial_admin', 10)")->fetchColumn();
    if ((int) $lock !== 1) {
        throw new RuntimeException('Could not acquire the initial-admin setup lock.');
    }

    try {
        $users = new User($pdo);
        if ($users->countAll() !== 0) {
            throw new RuntimeException('Admin setup is disabled because a user account already exists.');
        }

        $pdo->beginTransaction();
        try {
            $id = $users->create([
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'password' => $password,
                'role' => 'admin',
                'is_active' => 1,
            ]);
            ActivityLogger::record($pdo, $id, 'create_initial_admin', 'Initial administrator created through CLI.');
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('portal_kua_initial_admin')");
    }

    fwrite(STDOUT, "Initial administrator created successfully.\n");
    exit(0);
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
