<?php
declare(strict_types=1);

$adminUser = $adminUser ?? \Portal\Backend\Auth\AuthMiddleware::current();
$pageTitle = $pageTitle ?? 'Admin Portal KUA Cigeulis';
$adminBase = admin_route();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= admin_e($pageTitle) ?> | Admin KUA Cigeulis</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= admin_e($adminBase) ?>assets/admin.css" rel="stylesheet">
</head>
<body class="admin-body">
<div class="admin-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="admin-main">
        <?php require __DIR__ . '/navbar.php'; ?>
        <main class="admin-content">
            <?php foreach (['success', 'error'] as $alertType):
                $message = admin_flash($alertType);
                if ($message !== null): ?>
                    <div class="alert alert-<?= $alertType === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show" role="alert">
                        <?= admin_e($message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                <?php endif;
            endforeach; ?>
