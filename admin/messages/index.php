<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

use Portal\Backend\Messages\ContactMessageController;
use Portal\Core\HttpException;

$adminUser = admin_require_user(['admin']);
$pdo = admin_db();
$controller = new ContactMessageController($pdo);
$pageTitle = 'Pesan pengunjung';
$error = null;
$csrf = \Portal\Core\Csrf::token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $token = is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null;
        $postAction = (string) ($_POST['form_action'] ?? '');
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new InvalidArgumentException('Pesan tidak valid.');
        }
        if ($postAction === 'read') {
            $controller->markRead((int) $id, $token);
            admin_flash('success', 'Pesan ditandai sudah dibaca.');
        } elseif ($postAction === 'delete') {
            $controller->delete((int) $id, $token);
            admin_flash('success', 'Pesan berhasil dihapus.');
        } else {
            throw new InvalidArgumentException('Aksi tidak valid.');
        }
        admin_redirect('messages/');
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (HttpException $exception) {
        $error = $exception->statusCode === 419 ? 'Token keamanan kedaluwarsa. Muat ulang halaman.' : 'Pesan tidak dapat diproses.';
    }
}

$status = (string) ($_GET['status'] ?? '');
$response = $controller->inbox(['page' => $_GET['page'] ?? 1, 'status' => $status]);
$messages = $response['data'] ?? [];
$pagination = $response['meta']['pagination'] ?? [];
$newCount = (int) ($response['meta']['new_count'] ?? 0);
require __DIR__ . '/../includes/header.php';
?>
<div class="mb-4 d-flex flex-wrap align-items-end justify-content-between gap-3">
    <div><span class="eyebrow">Kotak masuk</span><h1 class="h3 fw-bold mb-1">Pesan pengunjung</h1><p class="text-secondary mb-0"><?= $newCount ?> pesan belum dibaca.</p></div>
    <div class="btn-group" role="group" aria-label="Filter pesan">
        <a class="btn <?= $status === '' ? 'btn-forest' : 'btn-outline-forest' ?>" href="<?= admin_e(admin_route('messages/')) ?>">Semua</a>
        <a class="btn <?= $status === 'new' ? 'btn-forest' : 'btn-outline-forest' ?>" href="<?= admin_e(admin_route('messages/?status=new')) ?>">Belum dibaca</a>
        <a class="btn <?= $status === 'read' ? 'btn-forest' : 'btn-outline-forest' ?>" href="<?= admin_e(admin_route('messages/?status=read')) ?>">Sudah dibaca</a>
    </div>
</div>
<?php if ($error !== null): ?><div class="alert alert-danger"><?= admin_e($error) ?></div><?php endif; ?>
<section class="panel-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Pengirim</th><th>Subjek</th><th>Pesan</th><th>Waktu</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php if ($messages === []): ?>
                <tr><td colspan="6" class="text-center text-secondary py-5"><i class="bi bi-envelope-open fs-3 d-block mb-2"></i>Belum ada pesan pengunjung.</td></tr>
            <?php else: foreach ($messages as $message): ?>
                <tr>
                    <td><div class="fw-semibold"><?= admin_e($message['name']) ?></div><small class="text-secondary d-block"><?= admin_e($message['email'] ?? '—') ?></small><small class="text-secondary"><?= admin_e($message['phone'] ?? '—') ?></small></td>
                    <td><?= admin_e($message['subject']) ?></td>
                    <td style="max-width:330px"><div class="text-wrap"><?= nl2br(admin_e($message['message'])) ?></div></td>
                    <td class="text-secondary small text-nowrap"><?= admin_e($message['created_at']) ?></td>
                    <td><span class="status-pill <?= $message['status'] === 'new' ? 'status-draft' : 'status-published' ?>"><?= $message['status'] === 'new' ? 'Baru' : 'Dibaca' ?></span></td>
                    <td class="text-end text-nowrap">
                        <?php if ($message['status'] === 'new'): ?>
                            <form method="post" class="d-inline">
                                <?= admin_csrf_field() ?><input type="hidden" name="form_action" value="read"><input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
                                <button class="btn btn-sm btn-outline-forest" type="submit" title="Tandai dibaca"><i class="bi bi-check2"></i></button>
                            </form>
                        <?php endif; ?>
                        <form method="post" class="d-inline" data-confirm="Hapus pesan ini? Tindakan ini tidak dapat dibatalkan.">
                            <?= admin_csrf_field() ?><input type="hidden" name="form_action" value="delete"><input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
