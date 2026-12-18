<header class="admin-topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn sidebar-toggle d-lg-none" type="button" data-sidebar-toggle aria-label="Buka navigasi"><i class="bi bi-list"></i></button>
        <div>
            <div class="topbar-kicker">KUA Kecamatan Cigeulis</div>
            <div class="topbar-title"><?= admin_e($pageTitle) ?></div>
        </div>
    </div>
    <div class="d-flex align-items-center gap-3">
        <span class="topbar-user d-none d-sm-inline"><?= admin_e($adminUser['name'] ?? '') ?></span>
        <form method="post" action="<?= admin_e(admin_route('logout.php')) ?>" class="m-0">
            <?= admin_csrf_field() ?>
            <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="bi bi-box-arrow-right me-sm-1"></i><span class="d-none d-sm-inline">Keluar</span></button>
        </form>
    </div>
</header>
