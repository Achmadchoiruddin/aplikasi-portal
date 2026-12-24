<?php
$pageTitle = $pageTitle ?? portal_setting('portal_name', 'Portal Gateway KUA Cigeulis');
$pageDescription = $pageDescription ?? portal_setting(
    'portal_description',
    'Pusat informasi dan akses layanan digital KUA Cigeulis.'
);
$activePage = $activePage ?? '';
$bodyClass = $bodyClass ?? '';
$portalName = portal_setting('portal_name', 'Portal Gateway KUA Cigeulis');
$portalLogo = portal_image_url(portal_setting('portal_logo'));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= portal_e($pageDescription) ?>">
    <meta name="theme-color" content="#103c2d">
    <title><?= portal_e($pageTitle) ?> | <?= portal_e($portalName) ?></title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= portal_e(portal_url('frontend/assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="<?= portal_e($bodyClass) ?>">
<div class="topbar">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-building me-2" aria-hidden="true"></i><?= portal_e(portal_setting('institution_name', 'Kantor Urusan Agama Kecamatan Cigeulis')) ?></span>
        <span class="topbar-details d-flex flex-wrap justify-content-end align-items-center gap-3">
            <?php $portalEmail = portal_setting('email', 'kuacigeulispdg@gmail.com'); ?>
            <?php if ($portalEmail !== ''): ?>
                <a class="topbar-email" href="mailto:<?= portal_e($portalEmail) ?>"><i class="bi bi-envelope me-1" aria-hidden="true"></i><?= portal_e($portalEmail) ?></a>
            <?php endif; ?>
            <?php if (portal_setting('office_hours') !== ''): ?>
                <span class="topbar-hours"><i class="bi bi-clock me-2" aria-hidden="true"></i><?= portal_e(portal_setting('office_hours')) ?></span>
            <?php endif; ?>
        </span>
    </div>
</div>
<nav class="navbar navbar-expand-lg <?= $activePage === 'petugas' ? 'navbar-dark' : 'navbar-light' ?> site-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand brand-lockup" href="<?= portal_e(portal_url()) ?>">
            <?php if ($portalLogo): ?>
                <img class="brand-logo" src="<?= portal_e($portalLogo) ?>" alt="Logo Kementerian Agama Republik Indonesia">
            <?php else: ?>
                <span class="brand-mark" aria-hidden="true"><i class="bi bi-moon-stars-fill"></i></span>
            <?php endif; ?>
            <span class="brand-copy">
                <strong><?= portal_e($portalName) ?></strong>
                <small>Pelayanan dan informasi masyarakat</small>
            </span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#siteNavigation"
                aria-controls="siteNavigation" aria-expanded="false" aria-label="Buka navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="siteNavigation">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                <?php
                $navigation = [
                    'beranda' => ['Beranda', ''],
                    'layanan' => ['Layanan', 'frontend/pages/layanan.php'],
                    'berita' => ['Berita', 'frontend/pages/berita.php'],
                    'edukasi' => ['Edukasi', 'frontend/pages/edukasi.php'],
                    'dokumentasi' => ['Dokumentasi', 'frontend/pages/dokumentasi.php'],
                    'profil' => ['Profil KUA', 'frontend/pages/profil.php'],
                    'petugas' => ['Petugas', 'frontend/pages/petugas.php'],
                    'faq' => ['FAQ & Kontak', 'frontend/pages/faq.php'],
                ];
                foreach ($navigation as $key => [$label, $path]):
                    ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $activePage === $key ? 'active' : '' ?>"
                           <?= $activePage === $key ? 'aria-current="page"' : '' ?>
                           href="<?= portal_e(portal_url($path)) ?>"><?= portal_e($label) ?></a>
                    </li>
                <?php endforeach; ?>
                <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                    <a class="btn btn-forest btn-sm px-3" href="<?= portal_e(portal_url('frontend/pages/layanan.php')) ?>">
                        <i class="bi bi-arrow-up-right me-1" aria-hidden="true"></i>Akses layanan
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
<main>
    <?php if (!portal_database_available()): ?>
        <div class="container pt-3">
            <div class="alert alert-warning data-notice mb-0" role="status">
                <i class="bi bi-info-circle me-2" aria-hidden="true"></i>
                Data portal belum dapat dimuat. Silakan coba kembali nanti atau hubungi kantor melalui informasi yang tersedia.
            </div>
        </div>
    <?php endif; ?>
