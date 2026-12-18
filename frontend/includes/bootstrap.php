<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

$portalConfig = require PORTAL_ROOT . '/config/app.php';
$portalBaseUrl = rtrim($portalConfig['base_url'], '/');
$portalPdo = null;
$portalDatabaseAvailable = false;
$portalSettings = [];

try {
    $portalPdo = \Portal\Core\Database::connection();
    $portalDatabaseAvailable = true;
    $settingsResponse = (new \Portal\Backend\Settings\SettingsController($portalPdo))->publicSettings();
    $portalSettings = $settingsResponse['data'] ?? [];
} catch (Throwable $exception) {
    $portalDatabaseAvailable = false;
    error_log('Portal frontend data unavailable: ' . $exception->getMessage());
}

function portal_e(mixed $value): string
{
    return \Portal\Helpers\escape($value);
}

function portal_url(string $path = ''): string
{
    global $portalBaseUrl;
    return $portalBaseUrl . ($path === '' ? '' : '/' . ltrim($path, '/'));
}

function portal_setting(string $key, string $fallback = ''): string
{
    global $portalSettings;
    $value = $portalSettings[$key] ?? $fallback;
    if (!is_scalar($value)) {
        return $fallback;
    }
    $value = trim((string) $value);
    return $value === '' ? $fallback : $value;
}

function portal_image_url(?string $path): ?string
{
    if ($path === null || $path === '' || str_contains($path, '..') || str_contains($path, '\\')) {
        return null;
    }
    $segments = explode('/', trim($path, '/'));
    if (count($segments) !== 2 || in_array('', $segments, true)) {
        return null;
    }
    return portal_url('uploads/' . rawurlencode($segments[0]) . '/' . rawurlencode($segments[1]));
}

function portal_fetch(callable $operation): ?array
{
    $response = portal_fetch_response($operation);
    if ($response === null) {
        return null;
    }
    return isset($response['data']) && is_array($response['data']) ? $response['data'] : [];
}

function portal_fetch_response(callable $operation): ?array
{
    global $portalDatabaseAvailable;
    if (!$portalDatabaseAvailable) {
        return null;
    }
    try {
        $response = $operation();
        if (!is_array($response) || ($response['success'] ?? false) !== true) {
            throw new RuntimeException('Unexpected backend response.');
        }
        return $response;
    } catch (Throwable $exception) {
        error_log('Portal frontend query failed: ' . $exception->getMessage());
        $portalDatabaseAvailable = false;
        return null;
    }
}

function portal_format_date(?string $value, string $format = 'j F Y'): string
{
    if ($value === null || $value === '') {
        return '';
    }
    try {
        $date = new DateTimeImmutable($value);
    } catch (Throwable) {
        return $value;
    }
    $months = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    if ($format === 'j F Y') {
        return $date->format('j') . ' ' . $months[(int) $date->format('n')] . ' ' . $date->format('Y');
    }
    return $date->format($format);
}

function portal_category_name(array $categories, mixed $id): string
{
    return $categories[(int) $id]['name'] ?? '';
}

function portal_categories(string $type): array
{
    global $portalPdo;
    if (!$portalPdo) {
        return [];
    }
    $result = portal_fetch(
        fn() => \Portal\Core\Response::success(
            (new \Portal\Models\Category($portalPdo))->list($type, '', [
                'page' => 1,
                'limit' => 1000,
                'offset' => 0,
            ])
        )
    );
    $map = [];
    foreach (($result['items'] ?? []) as $category) {
        $map[(int) $category['id']] = $category;
    }
    return $map;
}

function portal_service_icon(string $categoryName): string
{
    $name = strtolower($categoryName);
    if (str_contains($name, 'nikah') || str_contains($name, 'pernikahan')) {
        return 'bi-heart';
    }
    if (str_contains($name, 'haji') || str_contains($name, 'umrah')) {
        return 'bi-airplane';
    }
    if (str_contains($name, 'zakat') || str_contains($name, 'wakaf')) {
        return 'bi-hand-heart';
    }
    if (str_contains($name, 'konsultasi')) {
        return 'bi-chat-heart';
    }
    return 'bi-box-arrow-up-right';
}

function portal_external_url(mixed $value): ?string
{
    if (!is_string($value) || filter_var($value, FILTER_VALIDATE_URL) === false) {
        return null;
    }
    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) ? $value : null;
}

function portal_query_page(): int
{
    $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $page === false ? 1 : min($page, 1000000000);
}

function portal_query_string(string $key, int $maxLength = 100): string
{
    $value = $_GET[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    return \Portal\Helpers\textSlice(trim($value), $maxLength);
}

function portal_detail(callable $operation): ?array
{
    global $portalDatabaseAvailable;
    if (!$portalDatabaseAvailable) {
        return null;
    }
    try {
        $response = $operation();
        return ($response['success'] ?? false) === true && is_array($response['data'] ?? null)
            ? $response['data']
            : null;
    } catch (InvalidArgumentException) {
        http_response_code(404);
        return null;
    } catch (Throwable $exception) {
        error_log('Portal frontend detail query failed: ' . $exception->getMessage());
        $portalDatabaseAvailable = false;
        return null;
    }
}

function portal_database_available(): bool
{
    global $portalDatabaseAvailable;
    return $portalDatabaseAvailable;
}
