<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
admin_redirect(\Portal\Backend\Auth\AuthMiddleware::current() ? 'dashboard.php' : 'login.php');
