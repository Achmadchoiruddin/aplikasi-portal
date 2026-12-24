<?php
$currentPath = trim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$isAdmin = ($adminUser['role'] ?? '') === 'admin';
$adminLogo = admin_upload_url((new \Portal\Models\Setting(admin_db()))->get('portal_logo'));
$navGroups = [
    'Utama' => [
        ['dashboard.php', 'Ringkasan', 'bi-grid-1x2'],
    ],
    'Konten portal' => [
        ['services/', 'Layanan digital', 'bi-grid'],
        ['news/', 'Berita', 'bi-newspaper'],
        ['education/', 'Edukasi', 'bi-book'],
        ['documentation/', 'Dokumentasi', 'bi-images'],
        ['faqs/', 'FAQ', 'bi-question-circle'],
    ],
];
if ($isAdmin) {
    $navGroups['Konten portal'][] = ['staff/', 'Data Petugas', 'bi-person-vcard'];
    $navGroups['Pengaturan'] = [
        ['categories/', 'Kategori', 'bi-tags'],
        ['home-appearance/', 'Pengaturan Tampilan Beranda', 'bi-image'],
        ['settings/', 'Pengaturan portal', 'bi-sliders'],
        ['users/', 'Administrator', 'bi-people'],
        ['activity/', 'Log aktivitas', 'bi-clock-history'],
    ];
}
?>
<div class="sidebar-scrim" data-sidebar-close></div>
<aside class="admin-sidebar" id="adminSidebar">
    <a class="sidebar-brand" href="<?= admin_e(admin_route('dashboard.php')) ?>">
        <?php if ($adminLogo): ?>
            <img class="admin-brand-logo admin-brand-logo-sidebar" src="<?= admin_e($adminLogo) ?>" alt="Logo Kementerian Agama Republik Indonesia">
        <?php else: ?>
            <span class="brand-mark brand-mark-small"><i class="bi bi-moon-stars-fill"></i></span>
        <?php endif; ?>
        <span><strong>Portal KUA</strong><small>Cigeulis · Admin</small></span>
    </a>
    <div class="sidebar-user">
        <span class="user-avatar"><?= admin_e(strtoupper(substr((string) ($adminUser['name'] ?? 'A'), 0, 1))) ?></span>
        <span class="min-w-0"><strong class="d-block text-truncate"><?= admin_e($adminUser['name'] ?? '') ?></strong><small><?= admin_e(ucfirst($adminUser['role'] ?? '')) ?></small></span>
    </div>
    <nav class="sidebar-navigation" aria-label="Navigasi admin">
        <?php foreach ($navGroups as $group => $items): ?>
            <div class="nav-group-label"><?= admin_e($group) ?></div>
            <?php foreach ($items as [$path, $label, $icon]):
                $href = admin_route($path);
                $active = $path === 'dashboard.php'
                    ? str_ends_with($currentPath, 'admin')
                    : str_contains($currentPath, trim($path, '/'));
                ?>
                <a class="sidebar-link <?= $active ? 'active' : '' ?>" href="<?= admin_e($href) ?>">
                    <i class="bi <?= admin_e($icon) ?>"></i><span><?= admin_e($label) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>
    <a class="sidebar-public-link" href="<?= admin_e(admin_route('../')) ?>"><i class="bi bi-box-arrow-up-right"></i> Lihat portal publik</a>
</aside>
