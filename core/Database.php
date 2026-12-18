<?php
declare(strict_types=1);

namespace Portal\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $config = require PORTAL_ROOT . '/config/database.php';
        if (!preg_match('/^[+-](?:(?:0[0-9]|1[0-3]):[0-5][0-9]|14:00)$/', $config['timezone_offset'])) {
            throw new RuntimeException('Invalid database timezone offset.');
        }
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        try {
            $connection = new PDO($dsn, $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $connection->exec("SET time_zone = '" . $config['timezone_offset'] . "'");
            self::$connection = $connection;
        } catch (PDOException $exception) {
            error_log('Portal database connection failed: ' . $exception->getMessage());
            throw new RuntimeException('Database service is unavailable. Check the server configuration.');
        }

        return self::$connection;
    }

    public static function useConnection(PDO $connection): void
    {
        self::$connection = $connection;
        self::$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        self::$connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        self::$connection->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    }
}
