<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use Portal\Backend\Staff\StaffController;
use Portal\Core\Csrf;
use Portal\Core\HttpException;

$adminUser = admin_require_user(['admin']);
$pdo = admin_db();
$controller = new StaffController($pdo);
$pageTitle = 'Data Petugas';
$csrf = Csrf::token();
$error = null;
$formAction = (string) ($_GET['action'] ?? '');
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$record = [
    'name' => '',
    'position' => '',
    'description' => '',
    'status' => 'active',
    'sort_order' => 0,
    'photo' => null,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = (string) ($_POST['form_action'] ?? '');
    $hasPostId = isset($_POST['id']) && $_POST['id'] !== '';
    $postId = $hasPostId
        ? filter_var($_POST['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : null;
    $token = is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null;
    try {
        if ($postAction === 'delete' && $postId !== false && $postId !== null) {
            $controller->delete($postId, $token);
            admin_flash('success', 'Data petugas berhasil dihapus.');
            admin_redirect('staff/');
        }
        if ($postAction === 'set_status' && $postId !== false && $postId !== null) {
            $status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
            $controller->setStatus($postId, $status, $token);
            admin_flash('success', 'Status petugas berhasil diperbarui.');
            admin_redirect('staff/');
        }
        if ($postAction === 'save' && !$hasPostId) {
                $controller->create($_POST, $_FILES['photo'] ?? null, $token);
                admin_flash('success', 'Data petugas berhasil ditambahkan.');
                admin_redirect('staff/');
        }
        if ($postAction === 'save' && $postId !== false && $postId !== null) {
            $controller->update($postId, $_POST, $_FILES['photo'] ?? null, $token);
            admin_flash('success', 'Data petugas berhasil diperbarui.');
            admin_redirect('staff/');
        }
        throw new InvalidArgumentException('Aksi data petugas tidak valid.');
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
        $formAction = 'edit';
        $id = $postId === false || $postId === null ? null : $postId;
        $record = array_merge($record, $_POST);
        if ($id !== null) {
            $record['id'] = $id;
        }
    } catch (HttpException $exception) {
        $error = $exception->statusCode === 419
            ? 'Token keamanan kedaluwarsa. Muat ulang halaman dan coba kembali.'
            : 'Akses atau permintaan tidak dapat diproses.';
    } catch (Throwable $exception) {
        error_log('Staff admin operation failed: ' . $exception->getMessage());
        $error = 'Data petugas belum dapat disimpan. Coba kembali.';
        $formAction = 'edit';
        $id = $postId === false || $postId === null ? null : $postId;
        $record = array_merge($record, $_POST);
        if ($id !== null) {
            $record['id'] = $id;
        }
    }
}

if ($formAction === 'edit' && $id !== false && $id !== null && !isset($record['id'])) {
    try {
        $record = $controller->show($id, $csrf)['data'];
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
        $formAction = '';
    }
}
$showForm = in_array($formAction, ['create', 'edit'], true);
$staffRows = $controller->adminIndex($csrf)['data'];
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <span class="eyebrow">Konten portal</span>
        <h1 class="h3 fw-bold mb-1">Data Petugas</h1>
        <p class="text-secondary mb-0">Kelola profil, foto, status, dan urutan tampilan petugas.</p>
    </div>
    <a class="btn btn-forest" href="<?= admin_e(admin_route('staff/?action=create')) ?>">
        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah petugas
    </a>
</div>
<?php if ($error !== null): ?><div class="alert alert-danger" role="alert"><?= admin_e($error) ?></div><?php endif; ?>

<?php if ($showForm): ?>
    <section class="admin-form-card mb-4">
        <h2 class="h5 fw-bold mb-3"><?= isset($record['id']) ? 'Edit petugas' : 'Tambah petugas' ?></h2>
        <form method="post" enctype="multipart/form-data">
            <?= admin_csrf_field() ?>
            <input type="hidden" name="form_action" value="save">
            <?php if (isset($record['id'])): ?><input type="hidden" name="id" value="<?= (int) $record['id'] ?>"><?php endif; ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="staff-name">Nama lengkap</label>
                    <input class="form-control" id="staff-name" name="name" type="text" maxlength="150" required value="<?= admin_e($record['name'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="staff-position">Jabatan</label>
                    <input class="form-control" id="staff-position" name="position" type="text" maxlength="150" required value="<?= admin_e($record['position'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="staff-description">Deskripsi singkat</label>
                    <textarea class="form-control" id="staff-description" name="description" rows="3" maxlength="1000"><?= admin_e($record['description'] ?? '') ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="staff-photo">Foto petugas <span class="text-secondary">(JPG/JPEG/PNG/WEBP, maks. 5 MB)</span></label>
                    <input class="form-control" id="staff-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
                    <?php $currentPhotoUrl = admin_staff_photo_url($record['photo'] ?? null); ?>
                    <?php if ($currentPhotoUrl !== ''): ?>
                        <div class="mt-2"><img class="staff-admin-photo" src="<?= admin_e($currentPhotoUrl) ?>" alt="Foto <?= admin_e($record['name'] ?? 'petugas') ?>"></div>
                    <?php elseif (isset($record['id'])): ?>
                        <div class="form-text">Belum ada foto tersimpan. Foto dapat ditambahkan nanti.</div>
                    <?php endif; ?>
                </div>
                <div class="col-sm-6 col-md-3">
                    <label class="form-label" for="staff-status">Status</label>
                    <select class="form-select" id="staff-status" name="status" required>
                        <option value="active" <?= ($record['status'] ?? '') === 'active' ? 'selected' : '' ?>>Aktif</option>
                        <option value="inactive" <?= ($record['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
                <div class="col-sm-6 col-md-3">
                    <label class="form-label" for="staff-sort-order">Urutan tampil</label>
                    <input class="form-control" id="staff-sort-order" name="sort_order" type="number" min="0" max="4294967295" required value="<?= admin_e($record['sort_order'] ?? 0) ?>">
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <button class="btn btn-forest" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i>Simpan data</button>
                <a class="btn btn-outline-secondary" href="<?= admin_e(admin_route('staff/')) ?>">Batal</a>
            </div>
        </form>
    </section>
<?php endif; ?>

<section class="admin-form-card">
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h5 fw-bold mb-0">Daftar petugas</h2>
        <span class="badge text-bg-light"><?= count($staffRows) ?> data</span>
    </div>
    <?php if ($staffRows === []): ?>
        <div class="text-center text-secondary py-5">
            <i class="bi bi-person-vcard fs-2 d-block mb-2" aria-hidden="true"></i>
            Belum ada data petugas. Pilih “Tambah petugas” untuk mulai mengisi.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle admin-staff-table">
                <thead><tr><th>Foto</th><th>Nama dan jabatan</th><th>Status</th><th>Urutan</th><th class="text-end">Tindakan</th></tr></thead>
                <tbody>
                    <?php foreach ($staffRows as $staff):
                        $photoUrl = admin_staff_photo_url($staff['photo'] ?? null);
                        ?>
                        <tr>
                            <td>
                                <?php if ($photoUrl !== ''): ?>
                                    <img class="staff-admin-thumb" src="<?= admin_e($photoUrl) ?>" alt="">
                                <?php else: ?>
                                    <span class="staff-admin-thumb staff-admin-thumb-empty" aria-label="Foto belum tersedia"><i class="bi bi-person" aria-hidden="true"></i></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= admin_e($staff['name']) ?></strong>
                                <div class="small text-secondary"><?= admin_e($staff['position']) ?></div>
                                <?php if (($staff['description'] ?? '') !== ''): ?><div class="small text-secondary mt-1"><?= admin_e($staff['description']) ?></div><?php endif; ?>
                            </td>
                            <td><span class="badge <?= $staff['status'] === 'active' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $staff['status'] === 'active' ? 'Aktif' : 'Nonaktif' ?></span></td>
                            <td><?= (int) $staff['sort_order'] ?></td>
                            <td>
                                <div class="d-flex flex-wrap justify-content-end gap-2">
                                    <a class="btn btn-sm btn-outline-forest" href="<?= admin_e(admin_route('staff/?action=edit&id=' . (int) $staff['id'])) ?>">Edit</a>
                                    <form method="post" class="m-0">
                                        <?= admin_csrf_field() ?>
                                        <input type="hidden" name="form_action" value="set_status">
                                        <input type="hidden" name="id" value="<?= (int) $staff['id'] ?>">
                                        <input type="hidden" name="status" value="<?= $staff['status'] === 'active' ? 'inactive' : 'active' ?>">
                                        <button class="btn btn-sm btn-outline-secondary" type="submit"><?= $staff['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                                    </form>
                                    <form method="post" class="m-0" data-confirm="Hapus data petugas ini beserta fotonya? Tindakan ini tidak dapat dibatalkan.">
                                        <?= admin_csrf_field() ?>
                                        <input type="hidden" name="form_action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $staff['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
