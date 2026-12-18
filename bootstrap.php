<?php
declare(strict_types=1);

if (!defined('PORTAL_ROOT')) {
    define('PORTAL_ROOT', __DIR__);
}
date_default_timezone_set((require __DIR__ . '/config/app.php')['timezone']);

spl_autoload_register(static function (string $class): void {
    $prefix = 'Portal\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $path = PORTAL_ROOT . DIRECTORY_SEPARATOR
        . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

require_once __DIR__ . '/helpers/functions.php';
