<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use Portal\Backend\Settings\SettingsController;
use Portal\Core\Csrf;
use Portal\Core\HttpException;

$adminUser = admin_require_user(['admin']);
$pdo = admin_db();
$controller = new SettingsController($pdo);
$pageTitle = 'Pengaturan Tampilan Beranda';
$error = null;
$success = null;
$csrf = Csrf::token();
$settings = $controller->index($csrf)['data'] ?? [];
$currentHero = (string) ($settings['home_hero_image'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $formAction = (string) ($_POST['form_action'] ?? '');
        $token = is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null;
        if ($formAction === 'upload') {
            $response = $controller->updateHomeHero(
                $_POST,
                isset($_FILES['home_hero_image']) ? $_FILES['home_hero_image'] : null,
                $token
            );
            admin_flash('success', (string) ($response['message'] ?? 'Foto background berhasil disimpan.'));
            admin_redirect('home-appearance/');
        }
        if ($formAction === 'reset') {
            $response = $controller->resetHomeHero($token);
            admin_flash('success', (string) ($response['message'] ?? 'Foto default berhasil dipulihkan.'));
            admin_redirect('home-appearance/');
        }
        throw new InvalidArgumentException('Aksi tidak valid.');
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (HttpException $exception) {
        $error = $exception->statusCode === 419
            ? 'Token keamanan kedaluwarsa. Muat ulang halaman.'
            : 'Perubahan tampilan tidak dapat disimpan.';
    } catch (Throwable $exception) {
        error_log('Home appearance update failed: ' . $exception->getMessage());
        $error = 'Foto belum dapat disimpan. Coba kembali.';
    }
}

$settings = $controller->index($csrf)['data'] ?? [];
$currentHero = (string) ($settings['home_hero_image'] ?? '');
$currentHeroUrl = $currentHero !== ''
    ? admin_upload_url($currentHero)
    : admin_upload_url(SettingsController::DEFAULT_HOME_HERO_IMAGE);
$isDefaultHero = $currentHero === '' || $currentHero === SettingsController::DEFAULT_HOME_HERO_IMAGE;

require __DIR__ . '/../includes/header.php';
?>
<div class="mb-4">
    <span class="eyebrow">Tampilan publik</span>
    <h1 class="h3 fw-bold mb-1">Pengaturan Tampilan Beranda</h1>
    <p class="text-secondary mb-0">Atur foto latar utama pada Hero Section halaman Beranda.</p>
</div>
<?php if ($success !== null): ?><div class="alert alert-success"><?= admin_e($success) ?></div><?php endif; ?>
<?php if ($error !== null): ?><div class="alert alert-danger"><?= admin_e($error) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-xl-7">
        <section class="admin-form-card">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h2 class="h5 mb-0">Foto background saat ini</h2>
                <?php if ($isDefaultHero): ?><span class="status-pill status-active">Foto default</span><?php endif; ?>
            </div>
            <?php if ($currentHeroUrl !== ''): ?>
                <div class="home-hero-preview-wrap">
                    <img id="currentHeroPreview" src="<?= admin_e($currentHeroUrl) ?>" alt="Foto background Beranda saat ini" class="home-hero-preview">
                    <div class="home-hero-preview-overlay">
                        <span class="eyebrow">Portal layanan masyarakat</span>
                        <strong>Portal Gateway<span>KUA Cigeulis</span></strong>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    </div>
    <div class="col-xl-5">
        <section class="admin-form-card">
            <h2 class="h5 mb-3">Unggah foto baru</h2>
            <form method="post" enctype="multipart/form-data">
                <?= admin_csrf_field() ?>
                <input type="hidden" name="form_action" value="upload">
                <label class="form-label" for="home_hero_image">Foto gedung KUA Cigeulis</label>
                <input class="form-control" id="home_hero_image" name="home_hero_image" type="file" accept="image/jpeg,image/png,image/webp" required>
                <div class="form-text mb-3">JPG, JPEG, PNG, atau WEBP; maksimal 5 MB.</div>
                <div id="homeHeroUploadPreview" class="home-hero-upload-preview mb-3" hidden>
                    <div class="small text-secondary mb-2">Preview foto baru</div>
                    <img id="homeHeroPreviewImage" alt="Preview foto background baru">
                </div>
                <button class="btn btn-forest w-100" type="submit">
                    <i class="bi bi-upload me-1"></i>Simpan foto background
                </button>
            </form>
            <hr>
            <form method="post" data-confirm="Kembalikan background Beranda ke foto gedung KUA default?">
                <?= admin_csrf_field() ?>
                <input type="hidden" name="form_action" value="reset">
                <button class="btn btn-outline-forest w-100" type="submit">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Kembalikan foto default
                </button>
            </form>
        </section>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
