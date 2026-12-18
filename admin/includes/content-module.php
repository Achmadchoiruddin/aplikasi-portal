<?php
declare(strict_types=1);

use Portal\Backend\Documentation\DocumentationController;
use Portal\Backend\Education\EducationController;
use Portal\Backend\Faqs\FaqController;
use Portal\Backend\News\NewsController;
use Portal\Backend\Services\ServiceController;
use Portal\Core\Csrf;

$definitions = [
    'services' => [
        'title' => 'Layanan digital',
        'category' => 'service',
        'image' => 'logo',
        'fields' => [
            'name' => ['Nama layanan', 'text', true],
            'description' => ['Deskripsi layanan', 'textarea', true],
            'url' => ['URL tujuan', 'url', true],
            'category_id' => ['Kategori', 'category', false],
            'status' => ['Status layanan', 'service_status', true],
            'sort_order' => ['Urutan tampil', 'number', true],
        ],
    ],
    'news' => [
        'title' => 'Berita',
        'category' => 'news',
        'image' => 'thumbnail',
        'fields' => [
            'title' => ['Judul berita', 'text', true],
            'summary' => ['Ringkasan', 'textarea', false],
            'content' => ['Konten berita', 'textarea', true],
            'category_id' => ['Kategori', 'category', false],
            'status' => ['Status publikasi', 'content_status', true],
            'published_at' => ['Tanggal publikasi', 'datetime', false],
        ],
    ],
    'education' => [
        'title' => 'Edukasi',
        'category' => 'education',
        'image' => 'thumbnail',
        'fields' => [
            'title' => ['Judul artikel', 'text', true],
            'summary' => ['Ringkasan', 'textarea', false],
            'content' => ['Konten artikel', 'textarea', true],
            'source_reference' => ['Referensi sumber', 'text', false],
            'category_id' => ['Kategori', 'category', false],
            'status' => ['Status publikasi', 'content_status', true],
            'published_at' => ['Tanggal publikasi', 'datetime', false],
        ],
    ],
    'documentation' => [
        'title' => 'Dokumentasi',
        'category' => 'documentation',
        'image' => null,
        'fields' => [
            'title' => ['Nama album', 'text', true],
            'description' => ['Deskripsi album', 'textarea', false],
            'event_date' => ['Tanggal kegiatan', 'date', false],
            'category_id' => ['Kategori', 'category', false],
            'status' => ['Status publikasi', 'content_status', true],
        ],
    ],
    'faqs' => [
        'title' => 'FAQ',
        'category' => null,
        'image' => null,
        'fields' => [
            'question' => ['Pertanyaan', 'text', true],
            'answer' => ['Jawaban', 'textarea', true],
            'sort_order' => ['Urutan tampil', 'number', true],
            'is_active' => ['Status tampil', 'checkbox', false],
        ],
    ],
];

if (!isset($definitions[$resource])) {
    http_response_code(404);
    exit('Modul tidak ditemukan.');
}

$definition = $definitions[$resource];
$pageTitle = 'Kelola ' . $definition['title'];
$user = admin_require_user();
$pdo = admin_db();
$csrf = Csrf::token();
$controller = match ($resource) {
    'services' => new ServiceController($pdo),
    'news' => new NewsController($pdo),
    'education' => new EducationController($pdo),
    'documentation' => new DocumentationController($pdo),
    'faqs' => new FaqController($pdo),
};
$action = (string) ($_GET['action'] ?? '');
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$record = null;
$error = null;
$categories = [];

if ($definition['category'] !== null) {
    $categoryQuery = $pdo->prepare('SELECT id, name FROM categories WHERE type = ? ORDER BY name');
    $categoryQuery->execute([$definition['category']]);
    $categories = $categoryQuery->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $postAction = (string) ($_POST['form_action'] ?? $action);
        $postId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($postAction === 'delete' && $postId !== false) {
            $token = is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null;
            match ($resource) {
                'services' => $controller->delete($postId, $token),
                'news' => $controller->delete($postId, $token),
                'education' => $controller->delete($postId, $token),
                'documentation' => $controller->deleteAlbum($postId, $token),
                'faqs' => $controller->delete($postId, $token),
            };
            admin_flash('success', $definition['title'] . ' berhasil dihapus.');
            admin_redirect($resource . '/');
        }

        if ($resource === 'documentation' && $postAction === 'upload_photos' && $postId !== false) {
            $files = $_FILES['photos'] ?? [];
            $captions = is_array($_POST['captions'] ?? null) ? $_POST['captions'] : [];
            if (count($captions) === 1 && is_string($captions[0])) {
                $captions = preg_split('/\R/u', $captions[0]) ?: [];
            }
            $controller->uploadPhotos($postId, $files, $captions, is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null);
            admin_flash('success', 'Foto berhasil diunggah.');
            admin_redirect('documentation/?action=photos&id=' . $postId);
        }

        if ($resource === 'documentation' && $postAction === 'delete_photo' && $postId !== false) {
            $photoId = filter_var($_POST['photo_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($photoId === false) {
                throw new InvalidArgumentException('Foto tidak valid.');
            }
            $controller->deletePhoto($postId, $photoId, is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null);
            admin_flash('success', 'Foto berhasil dihapus.');
            admin_redirect('documentation/?action=photos&id=' . $postId);
        }

        if ($resource === 'documentation' && $postAction === 'update_photo' && $postId !== false) {
            Csrf::validate(is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null);
            $photoId = filter_var($_POST['photo_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $caption = trim((string) ($_POST['caption'] ?? ''));
            $sortOrder = filter_var($_POST['sort_order'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($photoId === false || $sortOrder === false || \Portal\Helpers\textLength($caption) > 255) {
                throw new InvalidArgumentException('Keterangan atau urutan foto tidak valid.');
            }
            $pdo->beginTransaction();
            try {
                $updatePhoto = $pdo->prepare(
                    'UPDATE documentation_photos SET caption = ?, sort_order = ? WHERE id = ? AND album_id = ?'
                );
                $updatePhoto->execute([$caption === '' ? null : $caption, $sortOrder, $photoId, $postId]);
                if ($updatePhoto->rowCount() === 0) {
                    $photoCheck = $pdo->prepare('SELECT 1 FROM documentation_photos WHERE id = ? AND album_id = ?');
                    $photoCheck->execute([$photoId, $postId]);
                    if (!$photoCheck->fetchColumn()) {
                        throw new InvalidArgumentException('Foto tidak ditemukan di album ini.');
                    }
                }
                \Portal\Core\ActivityLogger::record($pdo, (int) $user['id'], 'update_documentation_photo', 'Photo ID ' . $photoId);
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            admin_flash('success', 'Keterangan dan urutan foto diperbarui.');
            admin_redirect('documentation/?action=photos&id=' . $postId);
        }

        if (!in_array($postAction, ['create', 'edit'], true)) {
            throw new InvalidArgumentException('Aksi formulir tidak valid.');
        }
        $token = is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null;
        $file = $definition['image'] !== null ? ($_FILES[$definition['image']] ?? null) : null;
        if ($resource === 'services') {
            $result = $postAction === 'create'
                ? $controller->create($_POST, $file, $token)
                : $controller->update((int) $postId, $_POST, $file, $token);
        } elseif ($resource === 'news' || $resource === 'education') {
            $result = $postAction === 'create'
                ? $controller->create($_POST, $file, $token)
                : $controller->update((int) $postId, $_POST, $file, $token);
        } elseif ($resource === 'documentation') {
            $result = $postAction === 'create'
                ? $controller->createAlbum($_POST, $token)
                : $controller->updateAlbum((int) $postId, $_POST, $token);
        } else {
            $result = $postAction === 'create'
                ? $controller->create($_POST, $token)
                : $controller->update((int) $postId, $_POST, $token);
        }
        admin_flash('success', (string) ($result['message'] ?? 'Data berhasil disimpan.'));
        admin_redirect($resource . '/');
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
        $action = (string) ($_POST['form_action'] ?? $action);
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    } catch (Throwable $exception) {
        error_log('Admin content operation failed: ' . $exception->getMessage());
        $error = 'Data belum dapat disimpan. Periksa isian atau coba kembali.';
        $action = (string) ($_POST['form_action'] ?? $action);
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    }
}

if ($id !== false && $id !== null) {
    try {
        $response = match ($resource) {
            'services', 'news', 'education', 'faqs' => $controller->show($id, $csrf),
            'documentation' => $controller->album($id, $csrf),
        };
        $record = $response['data'] ?? null;
    } catch (Throwable $exception) {
        if (in_array($action, ['edit', 'photos'], true)) {
            http_response_code(404);
            exit('Data tidak ditemukan.');
        }
    }
}

if ($action === 'photos' && $resource === 'documentation' && $record === null) {
    http_response_code(404);
    exit('Album tidak ditemukan.');
}

if ($action === 'edit' && $record === null) {
    http_response_code(404);
    exit('Data tidak ditemukan.');
}

require __DIR__ . '/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><span class="eyebrow">Manajemen konten</span><h1 class="h3 fw-bold mb-0"><?= admin_e($pageTitle) ?></h1></div>
    <?php if (!in_array($action, ['create', 'edit', 'photos'], true)): ?>
        <a class="btn btn-forest" href="?action=create"><i class="bi bi-plus-lg me-1"></i>Tambah <?= admin_e($definition['title']) ?></a>
    <?php endif; ?>
</div>
<?php if ($error !== null): ?><div class="alert alert-danger"><?= admin_e($error) ?></div><?php endif; ?>

<?php if ($action === 'photos' && $resource === 'documentation'): ?>
    <?php $photos = $record['photos'] ?? []; ?>
    <section class="admin-form-card mb-4">
        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
            <div><h2 class="h5 mb-1"><?= admin_e($record['title']) ?></h2><p class="text-secondary small mb-0">Kelola foto untuk album ini.</p></div>
            <a class="btn btn-sm btn-outline-secondary" href="<?= admin_e(admin_route('documentation/')) ?>">Kembali ke album</a>
        </div>
        <form method="post" enctype="multipart/form-data" action="?action=photos&id=<?= (int) $id ?>">
            <?= admin_csrf_field() ?>
            <input type="hidden" name="form_action" value="upload_photos">
            <input type="hidden" name="id" value="<?= (int) $id ?>">
            <div class="mb-3"><label class="form-label" for="photos">Pilih foto (JPG/JPEG/PNG/WEBP, maksimal 25 file)</label><input class="form-control" id="photos" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required></div>
            <div class="mb-3"><label class="form-label" for="captions">Keterangan foto (opsional, satu per baris sesuai urutan file)</label><textarea class="form-control" id="captions" name="captions[]" rows="2" placeholder="Keterangan singkat"></textarea><div class="form-text">Setiap foto dapat dikelola keterangannya dari daftar foto.</div></div>
            <button class="btn btn-forest" type="submit"><i class="bi bi-upload me-1"></i>Unggah foto</button>
        </form>
    </section>
    <section class="panel-card">
        <h2 class="h5 mb-3">Foto album <span class="text-secondary fw-normal">(<?= count($photos) ?>)</span></h2>
        <?php if ($photos === []): ?>
            <div class="empty-note"><i class="bi bi-images"></i><span>Album belum memiliki foto.</span></div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($photos as $photo): ?>
                    <div class="col-6 col-md-4 col-xl-3">
                        <article class="border rounded-3 bg-white overflow-hidden h-100">
                            <img class="w-100" style="height:150px;object-fit:cover" src="<?= admin_e(admin_upload_url($photo['filename'])) ?>" alt="<?= admin_e($photo['caption'] ?: $record['title']) ?>">
                            <div class="p-2">
                                <form method="post" action="?action=photos&id=<?= (int) $id ?>" class="mb-2">
                                    <?= admin_csrf_field() ?><input type="hidden" name="form_action" value="update_photo"><input type="hidden" name="id" value="<?= (int) $id ?>"><input type="hidden" name="photo_id" value="<?= (int) $photo['id'] ?>">
                                    <label class="visually-hidden" for="caption-<?= (int) $photo['id'] ?>">Keterangan foto</label><input class="form-control form-control-sm mb-2" id="caption-<?= (int) $photo['id'] ?>" name="caption" maxlength="255" value="<?= admin_e($photo['caption'] ?? '') ?>" placeholder="Keterangan foto">
                                    <label class="visually-hidden" for="sort-<?= (int) $photo['id'] ?>">Urutan foto</label><input class="form-control form-control-sm mb-2" id="sort-<?= (int) $photo['id'] ?>" name="sort_order" type="number" min="0" value="<?= (int) $photo['sort_order'] ?>">
                                    <button class="btn btn-sm btn-outline-forest w-100" type="submit">Simpan keterangan/urutan</button>
                                </form>
                                <form method="post" action="?action=photos&id=<?= (int) $id ?>" data-confirm="Hapus foto ini? Tindakan ini tidak dapat dibatalkan.">
                                    <?= admin_csrf_field() ?><input type="hidden" name="form_action" value="delete_photo"><input type="hidden" name="id" value="<?= (int) $id ?>"><input type="hidden" name="photo_id" value="<?= (int) $photo['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger w-100" type="submit"><i class="bi bi-trash me-1"></i>Hapus foto</button>
                                </form>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php elseif (in_array($action, ['create', 'edit'], true)): ?>
    <?php
    $editing = $action === 'edit';
    $values = array_merge($record ?? [], $_POST);
    $status = (string) ($values['status'] ?? ($resource === 'services' ? 'active' : 'draft'));
    ?>
    <form method="post" enctype="multipart/form-data" class="admin-form-card">
        <?= admin_csrf_field() ?>
        <input type="hidden" name="form_action" value="<?= $editing ? 'edit' : 'create' ?>">
        <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>
        <div class="row g-3">
        <?php foreach ($definition['fields'] as $field => [$label, $type, $required]): ?>
            <div class="col-12 <?= $type === 'textarea' ? '' : 'col-lg-6' ?>">
                <label class="form-label" for="<?= admin_e($field) ?>"><?= admin_e($label) ?><?= $required ? ' *' : '' ?></label>
                <?php if ($type === 'textarea'): ?>
                    <textarea class="form-control" id="<?= admin_e($field) ?>" name="<?= admin_e($field) ?>" rows="<?= $field === 'content' || $field === 'answer' ? 8 : 3 ?>" <?= $required ? 'required' : '' ?>><?= admin_e($_POST[$field] ?? $record[$field] ?? '') ?></textarea>
                <?php elseif ($type === 'category'): ?>
                    <select class="form-select" id="<?= admin_e($field) ?>" name="<?= admin_e($field) ?>" <?= $resource === 'services' ? 'data-other-category-select' : '' ?>>
                        <option value="">Tanpa kategori</option>
                        <?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (string) ($_POST[$field] ?? $record[$field] ?? '') === (string) $category['id'] ? 'selected' : '' ?>><?= admin_e($category['name']) ?></option><?php endforeach; ?>
                        <?php if ($resource === 'services'): ?><option value="other" <?= ($_POST[$field] ?? '') === 'other' ? 'selected' : '' ?>>Lainnya (ketik nama kategori)</option><?php endif; ?>
                    </select>
                    <?php if ($resource === 'services'): ?>
                        <div class="mt-2" data-other-category-field <?= ($_POST[$field] ?? '') === 'other' ? '' : 'hidden' ?>>
                            <label class="form-label" for="new_category_name">Nama kategori baru</label>
                            <input class="form-control" id="new_category_name" name="new_category_name" type="text" maxlength="120" value="<?= admin_e($_POST['new_category_name'] ?? '') ?>" <?= ($_POST[$field] ?? '') === 'other' ? 'required' : '' ?>>
                            <div class="form-text">Kategori baru akan disimpan dan tersedia untuk layanan berikutnya.</div>
                        </div>
                    <?php endif; ?>
                <?php elseif ($type === 'service_status' || $type === 'content_status'): ?>
                    <select class="form-select" id="<?= admin_e($field) ?>" name="<?= admin_e($field) ?>" required>
                        <?php foreach (($type === 'service_status' ? ['active' => 'Aktif', 'inactive' => 'Nonaktif'] : ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Arsip']) as $value => $labelText): ?>
                            <option value="<?= admin_e($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= admin_e($labelText) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php elseif ($type === 'checkbox'): ?>
                    <div class="form-check pt-2"><input class="form-check-input" id="<?= admin_e($field) ?>" type="checkbox" name="<?= admin_e($field) ?>" value="1" <?= !empty($_POST[$field] ?? $record[$field] ?? false) ? 'checked' : '' ?>><label class="form-check-label" for="<?= admin_e($field) ?>">Aktif dan tampil pada portal</label></div>
                <?php else:
                    $value = $_POST[$field] ?? $record[$field] ?? '';
                    if ($type === 'datetime' && $value !== '') $value = str_replace(' ', 'T', substr((string) $value, 0, 16));
                    ?>
                    <input class="form-control" id="<?= admin_e($field) ?>" name="<?= admin_e($field) ?>" type="<?= admin_e($type) ?>" value="<?= admin_e($value) ?>" <?= $required ? 'required' : '' ?> <?= $type === 'number' ? 'min="0"' : '' ?>>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php if ($definition['image'] !== null): ?>
            <div class="col-12">
                <label class="form-label" for="upload_image"><?= $definition['image'] === 'logo' ? 'Ikon atau gambar layanan' : 'Gambar konten' ?> <span class="text-secondary">(JPG/JPEG/PNG/WEBP, maks. 5 MB)</span></label>
                <input class="form-control" id="upload_image" type="file" name="<?= admin_e($definition['image']) ?>" accept="image/jpeg,image/png,image/webp">
                <?php if (!empty($record[$definition['image']])): ?><div class="mt-2"><img src="<?= admin_e(admin_upload_url($record[$definition['image']])) ?>" alt="Gambar tersimpan" style="max-height:120px;max-width:220px;object-fit:cover" class="rounded border"></div><?php endif; ?>
            </div>
        <?php endif; ?>
        </div>
        <div class="d-flex gap-2 mt-4">
            <button class="btn btn-forest" type="submit"><i class="bi bi-check2 me-1"></i>Simpan</button>
            <a class="btn btn-light" href="<?= admin_e(admin_route($resource . '/')) ?>">Batal</a>
        </div>
    </form>
<?php else: ?>
    <?php
    $query = ['page' => 1, 'limit' => 100];
    $response = match ($resource) {
        'services' => $controller->index($query, $csrf),
        'news' => $controller->index($query, $csrf),
        'education' => $controller->index($query, $csrf),
        'documentation' => $controller->albums($query, $csrf),
        'faqs' => $controller->index($query, $csrf),
    };
    $rows = $response['data'] ?? [];
    $categoryLabels = [];
    foreach ($categories as $category) {
        $categoryLabels[(int) $category['id']] = $category['name'];
    }
    ?>
    <section class="panel-card p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Konten</th><th>Status</th><?php if ($definition['category'] !== null): ?><th>Kategori</th><?php endif; ?><th>Terakhir diperbarui</th><th class="text-end">Tindakan</th></tr></thead>
                <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="<?= $definition['category'] !== null ? 5 : 4 ?>" class="text-center text-secondary py-5"><i class="bi bi-inbox fs-3 d-block mb-2"></i>Belum ada data untuk ditampilkan.</td></tr>
                <?php else: foreach ($rows as $row):
                    $title = $row['name'] ?? $row['title'] ?? $row['question'] ?? 'Tanpa judul';
                    $statusValue = $resource === 'faqs' ? (!empty($row['is_active']) ? 'active' : 'inactive') : (string) ($row['status'] ?? 'draft');
                    ?>
                    <tr>
                        <td><div class="fw-semibold"><?= admin_e($title) ?></div><small class="text-secondary">ID #<?= (int) $row['id'] ?></small></td>
                        <td><span class="status-pill status-<?= admin_e($statusValue) ?>"><?= admin_e(ucfirst($statusValue)) ?></span></td>
                        <?php if ($definition['category'] !== null): ?><td><?= admin_e($categoryLabels[(int) ($row['category_id'] ?? 0)] ?? '—') ?></td><?php endif; ?>
                        <td class="text-secondary small"><?= admin_e($row['updated_at'] ?? $row['created_at'] ?? '—') ?></td>
                        <td><div class="d-flex justify-content-end gap-2">
                            <?php if ($resource === 'documentation'): ?><a class="btn btn-sm btn-outline-secondary" href="?action=photos&id=<?= (int) $row['id'] ?>"><i class="bi bi-images me-1"></i>Foto</a><?php endif; ?>
                            <a class="btn btn-sm btn-outline-forest" href="?action=edit&id=<?= (int) $row['id'] ?>"><i class="bi bi-pencil me-1"></i>Ubah</a>
                            <form method="post" data-confirm="Hapus data ini? Tindakan ini tidak dapat dibatalkan.">
                                <?= admin_csrf_field() ?><input type="hidden" name="form_action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Hapus"><i class="bi bi-trash"></i></button>
                            </form>
                        </div></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/footer.php'; ?>

<?php
