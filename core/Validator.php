<?php
declare(strict_types=1);

namespace Portal\Core;

use InvalidArgumentException;

final class Validator
{
    public static function requiredString(array $input, string $key, int $maxLength): string
    {
        $raw = $input[$key] ?? '';
        if (!is_string($raw) && !is_numeric($raw)) {
            throw new InvalidArgumentException("Invalid {$key} value.");
        }
        $value = trim((string) $raw);
        if ($value === '' || \Portal\Helpers\textLength($value) > $maxLength) {
            throw new InvalidArgumentException("Invalid {$key} value.");
        }
        return $value;
    }

    public static function optionalString(array $input, string $key, int $maxLength): ?string
    {
        $raw = $input[$key] ?? '';
        if (!is_string($raw) && !is_numeric($raw)) {
            throw new InvalidArgumentException("Invalid {$key} value.");
        }
        $value = trim((string) $raw);
        if (\Portal\Helpers\textLength($value) > $maxLength) {
            throw new InvalidArgumentException("Invalid {$key} value.");
        }
        return $value === '' ? null : $value;
    }

    public static function positiveInt(mixed $value, string $field = 'id'): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new InvalidArgumentException("Invalid {$field}.");
        }
        return $id;
    }

    public static function optionalPositiveInt(mixed $value, string $field): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        return self::positiveInt($value, $field);
    }

    public static function enum(mixed $value, array $allowed, string $field): string
    {
        if (!is_string($value) || !in_array($value, $allowed, true)) {
            throw new InvalidArgumentException("Invalid {$field}.");
        }
        return $value;
    }

    public static function url(array $input, string $key): string
    {
        $value = self::requiredString($input, $key, 2048);
        $parts = parse_url($value);
        if (
            filter_var($value, FILTER_VALIDATE_URL) === false
            || !is_array($parts)
            || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
        ) {
            throw new InvalidArgumentException("Invalid {$key}; only HTTP and HTTPS URLs are accepted.");
        }
        return $value;
    }

    public static function email(array $input, string $key = 'email'): string
    {
        $email = self::requiredString($input, $key, 190);
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException("Invalid {$key}.");
        }
        return $email;
    }

    public static function date(array $input, string $key): ?string
    {
        $value = self::optionalString($input, $key, 10);
        if ($value === null) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException("Invalid {$key}; use YYYY-MM-DD.");
        }
        return $value;
    }

    public static function dateTime(array $input, string $key): ?string
    {
        $value = self::optionalString($input, $key, 19);
        if ($value === null) {
            return null;
        }
        foreach (['!Y-m-d H:i:s', '!Y-m-d\TH:i'] as $format) {
            $dateTime = \DateTimeImmutable::createFromFormat($format, $value);
            if ($dateTime && $dateTime->format(str_contains($format, '\T') ? 'Y-m-d\TH:i' : 'Y-m-d H:i:s') === $value) {
                return $dateTime->format('Y-m-d H:i:s');
            }
        }
        throw new InvalidArgumentException("Invalid {$key} date and time.");
    }

    public static function integer(array $input, string $key, int $default = 0): int
    {
        $value = $input[$key] ?? $default;
        $result = filter_var($value, FILTER_VALIDATE_INT);
        if ($result === false || $result < 0) {
            throw new InvalidArgumentException("Invalid {$key}.");
        }
        return $result;
    }

    public static function boolean(array $input, string $key, bool $default = false): bool
    {
        if (!array_key_exists($key, $input)) {
            return $default;
        }
        $value = filter_var($input[$key], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($value === null) {
            throw new InvalidArgumentException("Invalid {$key}.");
        }
        return $value;
    }

}
