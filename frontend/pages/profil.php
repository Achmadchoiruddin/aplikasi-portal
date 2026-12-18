<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$pageTitle = 'Profil KUA';
$pageDescription = 'Profil KUA Cigeulis dan informasi kantor yang dikelola melalui portal.';
$activePage = 'profil';
$pageHeading = 'Profil KUA Cigeulis';
$pageLead = 'Informasi profil dan identitas kantor sesuai data yang tersedia pada portal.';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/page-hero.php';

$profileSections = [
    ['history', 'Sejarah singkat', 'bi-hourglass-split'],
    ['vision', 'Visi', 'bi-eye'],
    ['mission', 'Misi', 'bi-bullseye'],
];
$hasProfile = false;
$profileImage = portal_image_url(portal_setting('profile_image'));
foreach ($profileSections as [$key]) {
    if (trim(portal_setting($key)) !== '') {
        $hasProfile = true;
        break;
    }
}
?>
<section class="section-space">
    <div class="container">
        <?php if (!$hasProfile && $profileImage === null && !portal_database_available()): ?>
            <?php $emptyTitle = 'Profil belum dapat dimuat'; $emptyMessage = 'Informasi profil akan tersedia setelah koneksi database dapat digunakan.'; require __DIR__ . '/../includes/empty-state.php'; ?>
        <?php elseif (!$hasProfile && $profileImage === null): ?>
            <?php $emptyTitle = 'Informasi profil belum tersedia'; $emptyMessage = 'Sejarah, visi, dan misi akan tampil setelah diatur oleh pengelola portal.'; require __DIR__ . '/../includes/empty-state.php'; ?>
        <?php else: ?>
            <div class="row g-4">
                <?php if ($profileImage !== null): ?>
                    <div class="col-12">
                        <figure class="profile-office-figure">
                            <img class="profile-office-image" src="<?= portal_e($profileImage) ?>" alt="Foto gedung/kantor KUA Cigeulis" loading="lazy">
                        </figure>
                    </div>
                <?php endif; ?>
                <?php foreach ($profileSections as [$key, $label, $icon]):
                    $value = trim(portal_setting($key));
                    if ($value === '') {
                        continue;
                    }
                    ?>
                    <div class="col-lg-<?= $key === 'history' ? '12' : '6' ?>">
                        <article class="profile-panel h-100">
                            <span class="profile-symbol"><i class="bi <?= portal_e($icon) ?>" aria-hidden="true"></i></span>
                            <h2><?= portal_e($label) ?></h2>
                            <p class="profile-text mb-0"><?= portal_e($value) ?></p>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<section class="section-space section-tint">
    <div class="container">
        <div class="section-heading">
            <span class="eyebrow">Lokasi dan pelayanan</span>
            <h2 class="section-title">Informasi kantor</h2>
            <p class="section-intro">Informasi ditampilkan hanya jika telah disediakan oleh pengelola portal.</p>
        </div>
        <?php require __DIR__ . '/../includes/contact-details.php'; ?>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
