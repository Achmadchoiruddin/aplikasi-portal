<?php
require __DIR__ . '/admin_header.php';
$action = $_GET['action'] ?? '';
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT) ?: null;
$record = $id ? $controller->find($id) : null;
if ($action === 'edit' && !$record) {
    http_response_code(404);
    exit('Data tidak ditemukan.');
}
$labels = [
    'name' => 'Nama layanan', 'title' => 'Judul', 'description' => 'Deskripsi',
    'url' => 'URL tujuan', 'summary' => 'Ringkasan', 'content' => 'Konten',
    'source_reference' => 'Referensi sumber', 'status' => 'Status',
    'published_at' => 'Waktu publikasi', 'event_date' => 'Tanggal kegiatan',
    'question' => 'Pertanyaan', 'answer' => 'Jawaban', 'category' => 'Kategori',
    'sort_order' => 'Urutan', 'category_id' => 'ID kategori', 'is_active' => 'Status tampil',
];
$inputFields = $controller->fields;
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action !== 'delete') {
    try {
        verify_csrf();
        $savedId = $controller->save($_POST, $_FILES, $id);
        flash('success', 'Data berhasil disimpan.');
        redirect('?action=edit&id=' . $savedId);
    } catch (InvalidArgumentException | RuntimeException $exception) {
        $errors[] = $exception->getMessage();
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'delete') {
    try {
        verify_csrf();
        $controller->delete((int) ($_POST['id'] ?? 0));
        flash('success', 'Data berhasil dihapus.');
        redirect('./');
    } catch (InvalidArgumentException | RuntimeException $exception) {
        $errors[] = $exception->getMessage();
    }
}
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3"><?= e($pageTitle) ?></h1>
    <?php if ($action !== 'create' && $action !== 'edit'): ?><a class="btn btn-success" href="?action=create">Tambah</a><?php endif; ?>
</div>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<?php if (in_array($action, ['create', 'edit'], true)): ?>
    <form method="post" enctype="multipart/form-data" class="card card-body">
        <?= csrf_field() ?>
        <?php foreach ($inputFields as $field => $type): ?>
            <div class="mb-3">
                <label class="form-label" for="<?= e($field) ?>"><?= e($labels[$field] ?? ucfirst(str_replace('_', ' ', $field))) ?></label>
                <?php if ($type === 'checkbox'): ?>
                    <div class="form-check"><input class="form-check-input" id="<?= e($field) ?>" type="checkbox" name="<?= e($field) ?>" value="1" <?= !empty($_POST[$field] ?? $record[$field] ?? false) ? 'checked' : '' ?>><label class="form-check-label" for="<?= e($field) ?>">Aktif / tampilkan</label></div>
                <?php elseif (in_array($field, ['content', 'description', 'answer', 'summary'], true)): ?>
                    <textarea class="form-control" id="<?= e($field) ?>" name="<?= e($field) ?>" rows="<?= $field === 'content' || $field === 'answer' ? 7 : 3 ?>" <?= $type === 'required' ? 'required' : '' ?>><?= e($_POST[$field] ?? $record[$field] ?? '') ?></textarea>
                <?php elseif ($field === 'status'): ?>
                    <select class="form-select" id="<?= e($field) ?>" name="<?= e($field) ?>">
                        <?php foreach (($resourceName === 'services' ? ['active' => 'Aktif', 'inactive' => 'Nonaktif'] : ['draft' => 'Draft', 'published' => 'Terbit', 'archived' => 'Arsip']) as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= ($_POST[$field] ?? $record[$field] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <input class="form-control" id="<?= e($field) ?>" name="<?= e($field) ?>" value="<?= e($_POST[$field] ?? $record[$field] ?? '') ?>" <?= $type === 'required' ? 'required' : '' ?>>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php if ($controller->imageField): ?>
            <div class="mb-3">
                <label class="form-label" for="image">Gambar (JPG/JPEG/PNG/WEBP, maks. 5 MB)</label>
                <input class="form-control" id="image" type="file" name="<?= e($controller->imageField) ?>" accept="image/jpeg,image/png,image/webp">
                <?php if ($record[$controller->imageField] ?? null): ?><p class="small mt-2">Gambar saat ini: <?= e($record[$controller->imageField]) ?></p><?php endif; ?>
            </div>
        <?php endif; ?>
        <div><button class="btn btn-success">Simpan</button> <a class="btn btn-secondary" href="./">Kembali</a></div>
    </form>
<?php else: ?>
    <div class="table-responsive bg-white rounded shadow-sm">
        <table class="table table-striped mb-0">
            <thead><tr><th>ID</th><th>Nama / judul</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($controller->all() as $row): ?>
                <tr>
                    <td><?= (int) $row['id'] ?></td>
                    <td><?= e($row['name'] ?? $row['title'] ?? $row['question'] ?? '-') ?></td>
                    <td><?php
                        $visible = $resourceName === 'services'
                            ? (($row['status'] ?? '') === 'active')
                            : ($resourceName === 'faqs'
                                ? !empty($row['is_active'])
                                : (($row['status'] ?? '') === 'published'));
                        echo $visible ? 'Tampil' : 'Draft / nonaktif';
                    ?></td>
                    <td class="d-flex gap-2">
                        <a class="btn btn-sm btn-outline-primary" href="?action=edit&id=<?= (int) $row['id'] ?>">Ubah</a>
                        <?php if ($resourceName === 'documentation'): ?><a class="btn btn-sm btn-outline-secondary" href="photos.php?id=<?= (int) $row['id'] ?>">Foto</a><?php endif; ?>
                        <form method="post" action="?action=delete" onsubmit="return confirm('Hapus data ini?')">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/admin_footer.php'; ?>
