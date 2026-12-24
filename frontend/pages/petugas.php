<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$staffResponse = portal_fetch_response(
    fn() => (new \Portal\Backend\Staff\StaffController($portalPdo))->publicIndex()
);
$staffMembers = $staffResponse['data'] ?? null;
$pageTitle = 'Data Petugas';
$pageDescription = 'Data petugas KUA Cigeulis yang telah diaktifkan oleh pengelola portal.';
$activePage = 'petugas';
$bodyClass = 'staff-directory-page';
$pageHeading = 'Data Petugas KUA Cigeulis';
$pageLead = 'Informasi petugas KUA Cigeulis yang dikelola melalui Portal Gateway.';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/page-hero.php';
?>
<section class="section-space">
    <div class="container">
        <?php if ($staffMembers === null): ?>
            <?php $emptyTitle = 'Data petugas belum dapat dimuat'; $emptyMessage = 'Silakan coba kembali nanti atau hubungi pengelola portal.'; require __DIR__ . '/../includes/empty-state.php'; ?>
        <?php elseif ($staffMembers === []): ?>
            <?php $emptyTitle = 'Data petugas belum tersedia'; $emptyMessage = 'Informasi petugas aktif akan ditampilkan setelah ditambahkan oleh pengelola portal.'; require __DIR__ . '/../includes/empty-state.php'; ?>
        <?php else: ?>
            <div class="row g-4 staff-grid">
                <?php foreach ($staffMembers as $staff):
                    $photoName = $staff['photo'] ?? null;
                    $displayPhotoName = null;
                    if (is_string($photoName) && preg_match('/^petugas-[a-f0-9]{32}\.(jpg|png|webp)$/', $photoName)) {
                        $transparentName = pathinfo($photoName, PATHINFO_FILENAME) . '-transparent.png';
                        $transparentPath = PORTAL_ROOT . '/frontend/assets/images/petugas/' . $transparentName;
                        $originalPath = PORTAL_ROOT . '/frontend/assets/images/petugas/' . $photoName;
                        if (is_file($transparentPath) && !is_link($transparentPath)) {
                            $displayPhotoName = $transparentName;
                        } elseif (is_file($originalPath) && !is_link($originalPath)) {
                            $displayPhotoName = $photoName;
                        }
                    }
                    $photoUrl = $displayPhotoName !== null
                        ? portal_url('frontend/assets/images/petugas/' . rawurlencode($displayPhotoName))
                        : null;
                    ?>
                    <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                        <article class="staff-card">
                            <?php if ($photoUrl !== null): ?>
                                <div class="staff-photo-frame">
                                    <img class="staff-profile-photo" src="<?= portal_e($photoUrl) ?>" alt="Foto <?= portal_e($staff['name']) ?>" loading="lazy">
                                </div>
                            <?php else: ?>
                                <div class="staff-photo-frame staff-photo-placeholder" role="img" aria-label="Foto <?= portal_e($staff['name']) ?> belum tersedia">
                                    <i class="bi bi-person-badge" aria-hidden="true"></i>
                                    <span>Foto belum tersedia</span>
                                </div>
                            <?php endif; ?>
                            <div class="staff-card-body">
                                <h2><?= portal_e($staff['name']) ?></h2>
                                <p class="staff-role"><?= portal_e($staff['position']) ?></p>
                                <?php if (trim((string) ($staff['description'] ?? '')) !== ''): ?>
                                    <p class="staff-description"><?= portal_e($staff['description']) ?></p>
                                <?php endif; ?>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
