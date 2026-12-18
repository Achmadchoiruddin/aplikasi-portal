<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$article = $id === false || $id === null
    ? null
    : portal_detail(fn() => (new \Portal\Backend\Education\EducationController($portalPdo))->publicShow($id));
if (!$article) {
    http_response_code(portal_database_available() ? 404 : 503);
}
$categories = portal_categories('education');
$pageTitle = $article['title'] ?? 'Materi tidak ditemukan';
$pageDescription = $article['summary'] ?? 'Detail materi edukasi KUA Cigeulis.';
$activePage = 'edukasi';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-3">
                <li class="breadcrumb-item"><a href="<?= portal_e(portal_url()) ?>">Beranda</a></li>
                <li class="breadcrumb-item"><a href="<?= portal_e(portal_url('frontend/pages/edukasi.php')) ?>">Edukasi</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= portal_e($article['title'] ?? 'Detail materi') ?></li>
            </ol>
        </nav>
        <?php if ($article): ?>
            <?php $categoryName = portal_category_name($categories, $article['category_id'] ?? null); ?>
            <?php if ($categoryName !== ''): ?><span class="eyebrow"><?= portal_e($categoryName) ?></span><?php endif; ?>
            <h1 class="page-title"><?= portal_e($article['title']) ?></h1>
            <div class="article-meta mt-3">
                <?php if (!empty($article['published_at'])): ?><span><i class="bi bi-calendar3 me-1" aria-hidden="true"></i><?= portal_e(portal_format_date($article['published_at'])) ?></span><?php endif; ?>
            </div>
        <?php else: ?>
            <span class="eyebrow">Informasi</span>
            <h1 class="page-title">Materi tidak ditemukan</h1>
            <p class="page-lead">Materi ini tidak tersedia atau belum dipublikasikan.</p>
        <?php endif; ?>
    </div>
</section>
<section class="section-space">
    <div class="container article-detail">
        <?php if ($article): ?>
            <?php $image = portal_image_url($article['thumbnail'] ?? null); ?>
            <?php if ($image): ?><img class="article-detail-image" src="<?= portal_e($image) ?>" alt="" data-fallback><?php endif; ?>
            <?php if (!empty($article['summary'])): ?><p class="lead text-secondary"><?= portal_e($article['summary']) ?></p><?php endif; ?>
            <div class="article-body"><?= nl2br(portal_e($article['content'] ?? '')) ?></div>
            <?php if (!empty($article['source_reference'])): ?><p class="source-reference mt-4"><strong>Sumber/referensi:</strong> <?= portal_e($article['source_reference']) ?></p><?php endif; ?>
            <a class="detail-back mt-4" href="<?= portal_e(portal_url('frontend/pages/edukasi.php')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i>Kembali ke edukasi</a>
        <?php else: ?>
            <?php $emptyTitle = portal_database_available() ? 'Halaman tidak tersedia' : 'Materi belum dapat dimuat'; $emptyMessage = portal_database_available() ? 'Periksa kembali alamat materi atau kembali ke daftar edukasi.' : 'Silakan coba kembali setelah koneksi database tersedia.'; require __DIR__ . '/../includes/empty-state.php'; ?>
            <a class="btn btn-outline-forest mt-3" href="<?= portal_e(portal_url('frontend/pages/edukasi.php')) ?>">Lihat edukasi</a>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
