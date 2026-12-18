<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$adminUser = admin_require_user(['admin']);
$pdo = admin_db();
$pageTitle = 'Log aktivitas';
$activities = $pdo->query(
    'SELECT a.id, a.activity, a.description, a.ip_address, a.created_at, u.name AS user_name, u.username
     FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id
     ORDER BY a.created_at DESC, a.id DESC LIMIT 300'
)->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="mb-4"><span class="eyebrow">Jejak audit</span><h1 class="h3 fw-bold mb-1">Log aktivitas</h1><p class="text-secondary mb-0">Menampilkan hingga 300 aktivitas terakhir yang tercatat.</p></div>
<section class="panel-card p-0 overflow-hidden"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0"><thead><tr><th>Administrator</th><th>Aktivitas</th><th>Deskripsi</th><th>Alamat IP</th><th>Waktu</th></tr></thead><tbody>
    <?php if ($activities === []): ?><tr><td colspan="5" class="text-center text-secondary py-5"><i class="bi bi-clock-history fs-3 d-block mb-2"></i>Belum ada aktivitas.</td></tr>
    <?php else: foreach ($activities as $activity): ?><tr>
        <td><div class="fw-semibold"><?= admin_e($activity['user_name'] ?? 'Sistem / percobaan masuk') ?></div><small class="text-secondary"><?= admin_e($activity['username'] ?? '—') ?></small></td>
        <td><span class="status-pill"><?= admin_e(str_replace('_', ' ', $activity['activity'])) ?></span></td>
        <td><?= admin_e($activity['description'] ?? '—') ?></td><td class="text-secondary small"><?= admin_e($activity['ip_address'] ?? '—') ?></td>
        <td class="text-secondary small text-nowrap"><?= admin_e($activity['created_at']) ?></td>
    </tr><?php endforeach; endif; ?>
    </tbody></table>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
