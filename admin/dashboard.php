<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$user = admin_require_user();
$pdo = admin_db();
$pageTitle = 'Ringkasan dashboard';
$counts = [];
foreach ([
    'services' => 'Layanan digital',
    'news' => 'Berita',
    'education' => 'Edukasi',
    'documentation_albums' => 'Album dokumentasi',
    'faqs' => 'FAQ',
] as $table => $label) {
    $counts[$table] = (int) $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
}
$counts['users'] = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$latestNews = $pdo->query(
    'SELECT id, title, status, published_at, created_at FROM news ORDER BY created_at DESC, id DESC LIMIT 5'
)->fetchAll();
$recentActivity = $pdo->query(
    'SELECT a.activity, a.description, a.created_at, u.name AS user_name
     FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id
     ORDER BY a.created_at DESC, a.id DESC LIMIT 8'
)->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<section class="welcome-panel mb-4">
    <div>
        <span class="eyebrow">Ruang kerja administrator</span>
        <h1 class="h2 mb-2">Selamat datang, <?= admin_e($user['name']) ?></h1>
        <p class="mb-0 opacity-75">Pantau informasi portal dan kelola konten KUA Cigeulis dari satu tempat.</p>
    </div>
    <div class="welcome-icon"><i class="bi bi-buildings"></i></div>
</section>

<div class="row g-3 mb-4">
    <?php
    $icons = ['services' => 'bi-grid-1x2', 'news' => 'bi-newspaper', 'education' => 'bi-book', 'documentation_albums' => 'bi-images', 'faqs' => 'bi-question-circle', 'users' => 'bi-people'];
    foreach ($counts as $key => $count):
    ?>
        <div class="col-6 col-xl-2">
            <article class="metric-card h-100">
                <span class="metric-icon"><i class="bi <?= admin_e($icons[$key]) ?>"></i></span>
                <span class="metric-label"><?= admin_e([
                    'services' => 'Layanan digital',
                    'news' => 'Berita',
                    'education' => 'Edukasi',
                    'documentation_albums' => 'Dokumentasi',
                    'faqs' => 'FAQ',
                    'users' => 'Administrator',
                ][$key]) ?></span>
                <strong class="metric-value"><?= $count ?></strong>
            </article>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <section class="panel-card h-100">
            <div class="panel-heading">
                <div><span class="eyebrow">Konten</span><h2 class="h5 mb-0">Berita terbaru</h2></div>
                <a class="btn btn-sm btn-outline-forest" href="<?= admin_route('news/') ?>">Kelola berita</a>
            </div>
            <?php if ($latestNews === []): ?>
                <div class="empty-note"><i class="bi bi-newspaper"></i><span>Belum ada berita. Tambahkan berita pertama untuk mulai memperbarui portal.</span></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Judul</th><th>Status</th><th>Waktu</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($latestNews as $item): ?>
                            <tr>
                                <td class="fw-semibold"><?= admin_e($item['title']) ?></td>
                                <td><span class="status-pill status-<?= admin_e($item['status']) ?>"><?= admin_e(ucfirst($item['status'])) ?></span></td>
                                <td class="text-secondary small"><?= admin_e($item['published_at'] ?: $item['created_at']) ?></td>
                                <td><a class="btn btn-sm btn-light" href="<?= admin_route('news/?action=edit&id=' . (int) $item['id']) ?>" aria-label="Ubah berita"><i class="bi bi-pencil"></i></a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
    <div class="col-xl-5">
        <section class="panel-card h-100">
            <div class="panel-heading">
                <div><span class="eyebrow">Audit</span><h2 class="h5 mb-0">Aktivitas admin terbaru</h2></div>
                <a class="btn btn-sm btn-outline-forest" href="<?= admin_route('activity/') ?>">Lihat semua</a>
            </div>
            <?php if ($recentActivity === []): ?>
                <div class="empty-note"><i class="bi bi-clock-history"></i><span>Aktivitas akan tercatat di sini.</span></div>
            <?php else: ?>
                <ul class="activity-list">
                <?php foreach ($recentActivity as $item): ?>
                    <li>
                        <span class="activity-dot"><i class="bi bi-check2"></i></span>
                        <div class="min-w-0">
                            <div class="fw-semibold"><?= admin_e($item['user_name'] ?? 'Pengunjung') ?> · <?= admin_e(str_replace('_', ' ', $item['activity'])) ?></div>
                            <p class="small text-secondary mb-1 text-truncate"><?= admin_e($item['description'] ?? '') ?></p>
                            <time class="small text-muted"><?= admin_e($item['created_at']) ?></time>
                        </div>
                    </li>
                <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
