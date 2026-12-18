<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use Portal\Backend\Auth\AuthController;
use Portal\Core\ActivityLogger;
use Portal\Core\Csrf;
use Portal\Core\HttpException;
use Portal\Models\User;

$adminUser = admin_require_user(['admin']);
$pdo = admin_db();
$pageTitle = 'Manajemen administrator';
$action = (string) ($_GET['action'] ?? '');
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$record = null;
$error = null;
$usersModel = new User($pdo);

if ($id !== false && $id !== null) {
    $record = $usersModel->findById($id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $token = is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null;
        $postAction = (string) ($_POST['form_action'] ?? '');
        $postId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($postAction === 'status' && $postId !== false) {
            if (!in_array($_POST['is_active'] ?? null, ['0', '1'], true)) {
                throw new InvalidArgumentException('Status akun tidak valid.');
            }
            $active = ($_POST['is_active'] ?? '') === '1';
            $target = $usersModel->findById($postId);
            if (!$target) {
                throw new InvalidArgumentException('Akun tidak ditemukan.');
            }
            if (!$active && $target['role'] === 'admin' && (int) $target['is_active'] === 1) {
                $activeAdmins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
                if ($activeAdmins <= 1) {
                    throw new InvalidArgumentException('Administrator aktif terakhir tidak dapat dinonaktifkan.');
                }
            }
            (new AuthController($pdo))->setAccountStatus($postId, $active, $token);
            admin_flash('success', $active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
            admin_redirect('users/');
        }

        if (!in_array($postAction, ['create', 'edit'], true)) {
            throw new InvalidArgumentException('Aksi akun tidak valid.');
        }
        Csrf::validate($token);
        $name = trim((string) ($_POST['name'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $role = (string) ($_POST['role'] ?? '');
        if ($name === '' || \Portal\Helpers\textLength($name) > 120 || !preg_match('/^[a-zA-Z0-9._-]{3,60}$/', $username)) {
            throw new InvalidArgumentException('Nama atau username tidak valid.');
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190) {
            throw new InvalidArgumentException('Alamat email tidak valid.');
        }
        if (!in_array($role, ['admin', 'editor'], true)) {
            throw new InvalidArgumentException('Hak akses tidak valid.');
        }

        $password = (string) ($_POST['password'] ?? '');
        if ($postAction === 'create' || $password !== '') {
            if (strlen($password) < 12 || strlen($password) > 72
                || !preg_match('/[a-z]/', $password)
                || !preg_match('/[A-Z]/', $password)
                || !preg_match('/[0-9]/', $password)) {
                throw new InvalidArgumentException('Kata sandi harus 12–72 karakter dan memuat huruf kecil, huruf besar, serta angka.');
            }
        }

        $pdo->beginTransaction();
        try {
            if ($postAction === 'create') {
                $newId = $usersModel->create([
                    'name' => $name, 'username' => $username, 'email' => $email,
                    'password' => $password, 'role' => $role, 'is_active' => 1,
                ]);
                ActivityLogger::record($pdo, (int) $adminUser['id'], 'create_user', 'User ID ' . $newId);
            } else {
                $target = $usersModel->findById((int) $postId);
                if (!$target) {
                    throw new InvalidArgumentException('Akun tidak ditemukan.');
                }
                if ($target['role'] === 'admin' && $role !== 'admin' && (int) $target['is_active'] === 1) {
                    $activeAdmins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
                    if ($activeAdmins <= 1) {
                        throw new InvalidArgumentException('Hak akses administrator terakhir tidak dapat dicabut.');
                    }
                }
                $update = $pdo->prepare('UPDATE users SET name = ?, username = ?, email = ?, role = ? WHERE id = ?');
                $update->execute([$name, $username, $email, $role, $postId]);
                if ($password !== '') {
                    $usersModel->updatePassword((int) $postId, $password);
                }
                ActivityLogger::record($pdo, (int) $adminUser['id'], $password === '' ? 'update_user' : 'change_user_password', 'User ID ' . $postId);
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
        admin_flash('success', $postAction === 'create' ? 'Akun administrator berhasil dibuat.' : 'Akun administrator berhasil diperbarui.');
        admin_redirect('users/');
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
        $action = (string) ($_POST['form_action'] ?? $action);
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    } catch (HttpException $exception) {
        $error = $exception->statusCode === 419 ? 'Token keamanan kedaluwarsa. Muat ulang halaman.' : 'Aksi akun tidak dapat diproses.';
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23000') {
            $error = 'Username atau email telah digunakan akun lain.';
        } else {
            error_log('Administrator operation failed: ' . $exception->getMessage());
            $error = 'Akun belum dapat disimpan. Coba kembali.';
        }
        $action = (string) ($_POST['form_action'] ?? $action);
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    } catch (Throwable $exception) {
        error_log('Administrator operation failed: ' . $exception->getMessage());
        $error = 'Akun belum dapat disimpan. Coba kembali.';
        $action = (string) ($_POST['form_action'] ?? $action);
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    }
}

if ($action === 'edit' && !$record) {
    http_response_code(404);
    exit('Akun tidak ditemukan.');
}

require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><span class="eyebrow">Akses & hak pengguna</span><h1 class="h3 fw-bold mb-0"><?= in_array($action, ['create', 'edit'], true) ? ($action === 'create' ? 'Tambah administrator' : 'Ubah administrator') : 'Manajemen administrator' ?></h1></div>
    <?php if (!in_array($action, ['create', 'edit'], true)): ?><a class="btn btn-forest" href="?action=create"><i class="bi bi-person-plus me-1"></i>Tambah admin</a><?php endif; ?>
</div>
<?php if ($error !== null): ?><div class="alert alert-danger"><?= admin_e($error) ?></div><?php endif; ?>
<?php if (in_array($action, ['create', 'edit'], true)): ?>
    <form method="post" class="admin-form-card">
        <?= admin_csrf_field() ?><input type="hidden" name="form_action" value="<?= admin_e($action) ?>">
        <?php if ($action === 'edit'): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="name">Nama lengkap *</label><input class="form-control" id="name" name="name" maxlength="120" required value="<?= admin_e($_POST['name'] ?? $record['name'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label" for="username">Username *</label><input class="form-control" id="username" name="username" maxlength="60" pattern="[A-Za-z0-9._-]{3,60}" required value="<?= admin_e($_POST['username'] ?? $record['username'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label" for="email">Email *</label><input class="form-control" id="email" name="email" type="email" maxlength="190" required value="<?= admin_e($_POST['email'] ?? $record['email'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label" for="role">Hak akses *</label><select class="form-select" id="role" name="role" required><?php foreach (['admin' => 'Administrator · seluruh fitur', 'editor' => 'Editor · kelola konten'] as $value => $label): ?><option value="<?= admin_e($value) ?>" <?= (string) ($_POST['role'] ?? $record['role'] ?? 'editor') === $value ? 'selected' : '' ?>><?= admin_e($label) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label" for="password"><?= $action === 'create' ? 'Kata sandi *' : 'Kata sandi baru (opsional)' ?></label><input class="form-control" id="password" name="password" type="password" minlength="12" maxlength="72" <?= $action === 'create' ? 'required' : '' ?> autocomplete="new-password"><div class="form-text">Minimal 12 karakter, gabungan huruf kecil, huruf besar, dan angka.</div></div>
        </div>
        <div class="mt-4"><button class="btn btn-forest" type="submit">Simpan akun</button> <a class="btn btn-light" href="<?= admin_e(admin_route('users/')) ?>">Batal</a></div>
    </form>
<?php else:
    $result = $usersModel->list(1, 100);
    ?>
    <section class="panel-card p-0 overflow-hidden"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0"><thead><tr><th>Administrator</th><th>Username</th><th>Hak akses</th><th>Status</th><th>Login terakhir</th><th class="text-end">Tindakan</th></tr></thead><tbody>
        <?php foreach ($result['items'] as $account): ?><tr>
            <td><div class="fw-semibold"><?= admin_e($account['name']) ?></div><small class="text-secondary"><?= admin_e($account['email']) ?></small></td>
            <td><?= admin_e($account['username']) ?></td><td><?= admin_e(ucfirst($account['role'])) ?></td>
            <td><span class="status-pill status-<?= (int) $account['is_active'] === 1 ? 'active' : 'inactive' ?>"><?= (int) $account['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
            <td class="text-secondary small"><?= admin_e($account['last_login'] ?: 'Belum pernah') ?></td>
            <td><div class="d-flex justify-content-end gap-2">
                <a class="btn btn-sm btn-outline-forest" href="?action=edit&id=<?= (int) $account['id'] ?>">Ubah</a>
                <?php if ((int) $account['id'] !== (int) $adminUser['id']): ?>
                    <form method="post" data-confirm="<?= (int) $account['is_active'] === 1 ? 'Nonaktifkan akun ini?' : 'Aktifkan akun ini?' ?>">
                        <?= admin_csrf_field() ?><input type="hidden" name="form_action" value="status"><input type="hidden" name="id" value="<?= (int) $account['id'] ?>"><input type="hidden" name="is_active" value="<?= (int) $account['is_active'] === 1 ? '0' : '1' ?>">
                        <button class="btn btn-sm <?= (int) $account['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>" type="submit"><?= (int) $account['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                    </form>
                <?php else: ?><span class="small text-secondary align-self-center">Akun Anda</span><?php endif; ?>
            </div></td>
        </tr><?php endforeach; ?>
        </tbody></table>
    </div></section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
