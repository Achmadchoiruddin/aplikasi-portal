<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use Portal\Backend\Settings\SettingsController;
use Portal\Core\Csrf;
use Portal\Core\HttpException;

$adminUser = admin_require_user(['admin']);
$pdo = admin_db();
$controller = new SettingsController($pdo);
$pageTitle = 'Pengaturan portal';
$error = null;
$csrf = Csrf::token();
$settings = $controller->index($csrf)['data'] ?? [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $formAction = (string) ($_POST['form_action'] ?? 'save');
        if ($formAction === 'remove_logo' || $formAction === 'remove_profile_image') {
            $key = $formAction === 'remove_logo' ? 'portal_logo' : 'profile_image';
            $response = $controller->removeImage(
                $key,
                is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null
            );
            admin_flash('success', (string) ($response['message'] ?? 'Gambar berhasil dihapus.'));
            admin_redirect('settings/');
        }
        $response = $controller->update(
            $_POST,
            isset($_FILES['portal_logo']) ? $_FILES['portal_logo'] : null,
            is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null,
            isset($_FILES['profile_image']) ? $_FILES['profile_image'] : null,
        );
        admin_flash('success', (string) ($response['message'] ?? 'Pengaturan berhasil disimpan.'));
        admin_redirect('settings/');
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
        $settings = array_merge($settings, $_POST);
    } catch (HttpException $exception) {
        $error = $exception->statusCode === 419 ? 'Token keamanan kedaluwarsa. Muat ulang halaman.' : 'Pengaturan tidak dapat disimpan.';
    } catch (Throwable $exception) {
        error_log('Portal settings update failed: ' . $exception->getMessage());
        $error = 'Pengaturan belum dapat disimpan. Coba kembali.';
        $settings = array_merge($settings, $_POST);
    }
}

$fields = [
    'portal_name' => ['Nama portal', 'text'],
    'institution_name' => ['Nama instansi', 'text'],
    'portal_description' => ['Deskripsi portal', 'textarea'],
    'address' => ['Alamat kantor', 'textarea'],
    'phone' => ['Nomor telepon', 'tel'],
    'email' => ['Email kantor', 'email'],
    'office_hours' => ['Jam pelayanan', 'textarea'],
    'facebook_url' => ['URL Facebook', 'url'],
    'instagram_url' => ['URL Instagram', 'url'],
    'history' => ['Sejarah instansi', 'textarea'],
    'vision' => ['Visi', 'textarea'],
    'mission' => ['Misi', 'textarea'],
];
require __DIR__ . '/../includes/header.php';
?>
<div class="mb-4"><span class="eyebrow">Identitas & informasi publik</span><h1 class="h3 fw-bold mb-1">Pengaturan portal</h1><p class="text-secondary mb-0">Perubahan disimpan ke tabel <code>settings</code> dan langsung digunakan pada portal publik.</p></div>
<?php if ($error !== null): ?><div class="alert alert-danger"><?= admin_e($error) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="admin-form-card">
    <?= admin_csrf_field() ?>
    <div class="row g-3">
        <?php foreach ($fields as $key => [$label, $type]): ?>
            <div class="<?= in_array($key, ['portal_description', 'address', 'office_hours', 'history', 'vision', 'mission'], true) ? 'col-12' : 'col-md-6' ?>">
                <label class="form-label" for="<?= admin_e($key) ?>"><?= admin_e($label) ?><?= $key === 'portal_name' ? ' *' : '' ?></label>
                <?php if ($type === 'textarea'): ?><textarea class="form-control" id="<?= admin_e($key) ?>" name="<?= admin_e($key) ?>" rows="<?= in_array($key, ['portal_description', 'address', 'office_hours'], true) ? 2 : 3 ?>" maxlength="4000"><?= admin_e($settings[$key] ?? '') ?></textarea>
                <?php else: ?><input class="form-control" id="<?= admin_e($key) ?>" name="<?= admin_e($key) ?>" type="<?= admin_e($type) ?>" maxlength="4000" value="<?= admin_e($settings[$key] ?? '') ?>" <?= $key === 'portal_name' ? 'required' : '' ?>><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <div class="col-12">
            <label class="form-label" for="portal_logo">Logo portal <span class="text-secondary">(JPG/JPEG/PNG/WEBP, maks. 5 MB)</span></label>
            <input class="form-control" id="portal_logo" name="portal_logo" type="file" accept="image/jpeg,image/png,image/webp">
            <?php if (!empty($settings['portal_logo'])): ?><div class="mt-2"><img src="<?= admin_e(admin_upload_url($settings['portal_logo'])) ?>" alt="Logo portal saat ini" style="max-height:100px;max-width:220px" class="rounded border p-1 bg-white"></div><?php endif; ?>
        </div>
        <div class="col-12">
            <label class="form-label" for="profile_image">Foto gedung/kantor KUA <span class="text-secondary">(ditampilkan di halaman Profil KUA; JPG/JPEG/PNG/WEBP, maks. 5 MB)</span></label>
            <input class="form-control" id="profile_image" name="profile_image" type="file" accept="image/jpeg,image/png,image/webp">
            <?php if (!empty($settings['profile_image'])): ?><div class="mt-2"><img src="<?= admin_e(admin_upload_url($settings['profile_image'])) ?>" alt="Foto gedung/kantor KUA saat ini" style="max-height:180px;max-width:320px;object-fit:contain" class="rounded border p-1 bg-white"></div><?php endif; ?>
        </div>
    </div>
    <button class="btn btn-forest mt-4" type="submit"><i class="bi bi-check2 me-1"></i>Simpan pengaturan</button>
</form>
<?php if (!empty($settings['portal_logo']) || !empty($settings['profile_image'])): ?>
    <div class="d-flex flex-wrap gap-2 mt-3">
        <?php if (!empty($settings['portal_logo'])): ?>
            <form method="post" data-confirm="Hapus logo portal ini? Tindakan ini tidak dapat dibatalkan." class="m-0">
                <?= admin_csrf_field() ?>
                <input type="hidden" name="form_action" value="remove_logo">
                <button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash me-1"></i>Hapus logo portal</button>
            </form>
        <?php endif; ?>
        <?php if (!empty($settings['profile_image'])): ?>
            <form method="post" data-confirm="Hapus foto gedung/kantor KUA ini? Tindakan ini tidak dapat dibatalkan." class="m-0">
                <?= admin_csrf_field() ?>
                <input type="hidden" name="form_action" value="remove_profile_image">
                <button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash me-1"></i>Hapus foto gedung/kantor KUA</button>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
