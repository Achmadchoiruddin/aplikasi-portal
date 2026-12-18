<?php
declare(strict_types=1);

namespace Portal\Helpers;

function escape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function textLength(string $value): int
{
    $count = preg_match_all('/./us', $value);
    return $count === false ? strlen($value) : $count;
}

function textSlice(string $value, int $length): string
{
    if (preg_match('/^.{0,' . $length . '}/us', $value, $matches)) {
        return $matches[0];
    }
    return substr($value, 0, $length);
}

function slugify(string $value): string
{
    if (function_exists('iconv')) {
        $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
    }
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
    return trim($value, '-') ?: 'content';
}

function pagination(array $query, int $defaultLimit = 20, int $maximumLimit = 100): array
{
    $page = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $limit = filter_var($query['limit'] ?? $defaultLimit, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($page === false || $limit === false || $page > 1000000000) {
        throw new \InvalidArgumentException('Invalid pagination values.');
    }
    $limit = min($limit, $maximumLimit);
    return ['page' => $page, 'limit' => $limit, 'offset' => ($page - 1) * $limit];
}
