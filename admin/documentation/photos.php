<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
admin_require_user();
admin_redirect('documentation/?action=photos&id=' . rawurlencode((string) ($_GET['id'] ?? '')));
