<?php
$pageTitle = $pageTitle ?? 'Admin Portal KUA Cigeulis';
$adminUser = authenticated_admin();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/portal-kua-cigeulis/frontend/assets/css/app.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container">
        <a class="navbar-brand" href="/portal-kua-cigeulis/admin/dashboard.php">Admin KUA Cigeulis</a>
        <?php if ($adminUser): ?>
            <div class="d-flex align-items-center gap-3 text-white">
                <a class="text-white" href="/portal-kua-cigeulis/admin/services/">Layanan</a>
                <a class="text-white" href="/portal-kua-cigeulis/admin/news/">Berita</a>
                <a class="text-white" href="/portal-kua-cigeulis/admin/education/">Edukasi</a>
                <a class="text-white" href="/portal-kua-cigeulis/admin/documentation/">Dokumentasi</a>
                <a class="text-white" href="/portal-kua-cigeulis/admin/faqs/">FAQ</a>
                <a class="text-white" href="/portal-kua-cigeulis/admin/settings/">Pengaturan</a>
                <form method="post" action="/portal-kua-cigeulis/admin/logout.php" class="m-0">
                    <?= csrf_field() ?><button class="btn btn-sm btn-outline-light">Keluar</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</nav>
<main class="container py-4">
<?php foreach (['success', 'error'] as $alertType): $alert = flash($alertType); if ($alert): ?>
    <div class="alert alert-<?= $alertType === 'success' ? 'success' : 'danger' ?>"><?= e($alert) ?></div>
<?php endif; endforeach; ?>
