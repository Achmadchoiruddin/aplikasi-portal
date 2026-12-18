<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use Portal\Backend\Categories\CategoryController;
use Portal\Core\Csrf;
use Portal\Core\HttpException;
use Portal\Models\Category;

$adminUser = admin_require_user(['admin']);
$pdo = admin_db();
$controller = new CategoryController($pdo);
$pageTitle = 'Manajemen kategori';
$types = ['service' => 'Layanan', 'news' => 'Berita', 'education' => 'Edukasi', 'documentation' => 'Dokumentasi'];
$action = (string) ($_GET['action'] ?? '');
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$record = null;
$error = null;

if ($id !== false && $id !== null) {
    try {
        $record = (new Category($pdo))->find($id);
    } catch (Throwable $exception) {
        error_log('Category lookup failed: ' . $exception->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $token = is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null;
        $postAction = (string) ($_POST['form_action'] ?? '');
        $postId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($postAction === 'delete' && $postId !== false) {
            $controller->delete($postId, $token);
            admin_flash('success', 'Kategori berhasil dihapus.');
            admin_redirect('categories/');
        }
        if (!in_array($postAction, ['create', 'edit'], true)) {
            throw new InvalidArgumentException('Aksi kategori tidak valid.');
        }
        $result = $postAction === 'create'
            ? $controller->create($_POST, $token)
            : $controller->update((int) $postId, $_POST, $token);
        admin_flash('success', (string) ($result['message'] ?? 'Kategori berhasil disimpan.'));
        admin_redirect('categories/');
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
        $action = (string) ($_POST['form_action'] ?? $action);
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    } catch (HttpException $exception) {
        $error = $exception->statusCode === 419 ? 'Token keamanan kedaluwarsa. Muat ulang halaman.' : 'Aksi tidak dapat diproses.';
    } catch (Throwable $exception) {
        error_log('Category operation failed: ' . $exception->getMessage());
        $error = 'Kategori belum dapat disimpan. Periksa isian atau coba kembali.';
        $action = (string) ($_POST['form_action'] ?? $action);
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    }
}

if ($action === 'edit' && !$record) {
    http_response_code(404);
    exit('Kategori tidak ditemukan.');
}

$categoryRows = [];
foreach ($types as $type => $label) {
    $result = $controller->index(['type' => $type, 'page' => 1, 'limit' => 100], Csrf::token());
    foreach (($result['data'] ?? []) as $category) {
        $category['type_label'] = $label;
        $category['usage_count'] = (new Category($pdo))->usageCount((int) $category['id']);
        $categoryRows[] = $category;
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><span class="eyebrow">Taksonomi portal</span><h1 class="h3 fw-bold mb-0"><?= $action === 'create' || $action === 'edit' ? ($action === 'create' ? 'Tambah kategori' : 'Ubah kategori') : 'Manajemen kategori' ?></h1></div>
    <?php if (!in_array($action, ['create', 'edit'], true)): ?><a class="btn btn-forest" href="?action=create"><i class="bi bi-plus-lg me-1"></i>Tambah kategori</a><?php endif; ?>
</div>
<?php if ($error !== null): ?><div class="alert alert-danger"><?= admin_e($error) ?></div><?php endif; ?>
<?php if (in_array($action, ['create', 'edit'], true)): ?>
    <form method="post" class="admin-form-card">
        <?= admin_csrf_field() ?><input type="hidden" name="form_action" value="<?= admin_e($action) ?>">
        <?php if ($action === 'edit'): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>
        <div class="mb-3"><label class="form-label" for="name">Nama kategori *</label><input class="form-control" id="name" name="name" maxlength="120" required value="<?= admin_e($_POST['name'] ?? $record['name'] ?? '') ?>"></div>
        <div class="mb-3"><label class="form-label" for="type">Jenis kategori *</label><select class="form-select" id="type" name="type" required>
            <?php foreach ($types as $value => $label): ?><option value="<?= admin_e($value) ?>" <?= (string) ($_POST['type'] ?? $record['type'] ?? '') === $value ? 'selected' : '' ?>><?= admin_e($label) ?></option><?php endforeach; ?>
        </select></div>
        <div class="mb-3"><label class="form-label" for="description">Deskripsi</label><textarea class="form-control" id="description" name="description" rows="3" maxlength="2000"><?= admin_e($_POST['description'] ?? $record['description'] ?? '') ?></textarea></div>
        <button class="btn btn-forest" type="submit"><i class="bi bi-check2 me-1"></i>Simpan kategori</button>
        <a class="btn btn-light" href="<?= admin_e(admin_route('categories/')) ?>">Batal</a>
    </form>
<?php else: ?>
    <section class="panel-card p-0 overflow-hidden"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0"><thead><tr><th>Nama kategori</th><th>Jenis</th><th>Konten terkait</th><th class="text-end">Tindakan</th></tr></thead><tbody>
        <?php if ($categoryRows === []): ?><tr><td colspan="4" class="text-center text-secondary py-5">Belum ada kategori.</td></tr>
        <?php else: foreach ($categoryRows as $category): ?><tr>
            <td><div class="fw-semibold"><?= admin_e($category['name']) ?></div><small class="text-secondary"><?= admin_e($category['slug']) ?></small></td>
            <td><?= admin_e($category['type_label']) ?></td><td><?= (int) $category['usage_count'] ?> item</td>
            <td><div class="d-flex justify-content-end gap-2"><a class="btn btn-sm btn-outline-forest" href="?action=edit&id=<?= (int) $category['id'] ?>">Ubah</a>
                <form method="post" data-confirm="<?= $category['usage_count'] > 0 ? 'Kategori ini sedang digunakan. Penghapusan akan ditolak.' : 'Hapus kategori ini?' ?>">
                    <?= admin_csrf_field() ?><input type="hidden" name="form_action" value="delete"><input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger" type="submit" <?= $category['usage_count'] > 0 ? 'title="Kategori masih digunakan; penghapusan akan ditolak."' : '' ?>><i class="bi bi-trash"></i></button>
                </form>
            </div></td>
        </tr><?php endforeach; endif; ?>
        </tbody></table>
    </div></section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
