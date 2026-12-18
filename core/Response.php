<?php
declare(strict_types=1);

namespace Portal\Core;

use InvalidArgumentException;
use PDOException;
use Throwable;

final class Response
{
    public static function success(mixed $data = null, ?string $message = null, array $meta = []): array
    {
        return ['success' => true, 'message' => $message, 'data' => $data, 'meta' => $meta];
    }

    public static function send(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        exit;
    }

    public static function run(callable $operation): never
    {
        try {
            self::send($operation());
        } catch (HttpException $exception) {
            self::send([
                'success' => false,
                'message' => $exception->getMessage(),
                'data' => null,
                'meta' => [],
            ], $exception->statusCode);
        } catch (InvalidArgumentException $exception) {
            self::send([
                'success' => false,
                'message' => $exception->getMessage(),
                'data' => null,
                'meta' => [],
            ], 422);
        } catch (PDOException $exception) {
            error_log('Portal database operation failed: ' . $exception->getMessage());
            self::send([
                'success' => false,
                'message' => 'The requested operation could not be completed.',
                'data' => null,
                'meta' => [],
            ], 500);
        } catch (Throwable $exception) {
            error_log('Portal backend operation failed: ' . $exception->getMessage());
            self::send([
                'success' => false,
                'message' => 'An unexpected server error occurred.',
                'data' => null,
                'meta' => [],
            ], 500);
        }
    }
}
