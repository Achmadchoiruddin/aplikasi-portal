<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$page = portal_query_page();
$search = portal_query_string('q');
$selectedCategory = filter_var($_GET['category'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$query = ['page' => $page, 'limit' => 9, 'search' => $search];
if ($selectedCategory !== false && $selectedCategory !== null) {
    $query['category_id'] = $selectedCategory;
}
$response = portal_fetch_response(
    fn() => (new \Portal\Backend\News\NewsController($portalPdo))->publicIndex($query)
);
$articles = $response['data'] ?? null;
$pagination = $response['meta']['pagination'] ?? null;
$categories = portal_categories('news');
$pageTitle = 'Berita';
$pageDescription = 'Berita dan informasi terbaru KUA Cigeulis.';
$activePage = 'berita';
$pageHeading = 'Berita KUA';
$pageLead = 'Kabar dan informasi yang telah diterbitkan untuk masyarakat.';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/page-hero.php';
?>
<section class="section-space">
    <div class="container">
        <form class="filter-panel mb-4" method="get" action="<?= portal_e(portal_url('frontend/pages/berita.php')) ?>">
            <div class="row g-2 align-items-center">
                <div class="col-lg-7">
                    <label class="visually-hidden" for="newsSearch">Cari berita</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input class="form-control border-start-0" id="newsSearch" name="q" value="<?= portal_e($search) ?>" placeholder="Cari berita">
                    </div>
                </div>
                <div class="col-sm-8 col-lg-3">
                    <label class="visually-hidden" for="newsCategory">Kategori berita</label>
                    <select class="form-select" id="newsCategory" name="category">
                        <option value="">Semua kategori</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>" <?= (int) $selectedCategory === (int) $category['id'] ? 'selected' : '' ?>><?= portal_e($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-4 col-lg-2 d-grid"><button class="btn btn-forest" type="submit">Cari berita</button></div>
            </div>
        </form>

        <?php if ($articles === null || $articles === []): ?>
            <?php
            $emptyTitle = $articles === null ? 'Berita belum dapat dimuat' : 'Berita tidak ditemukan';
            $emptyMessage = $articles === null
                ? 'Berita akan ditampilkan setelah koneksi database tersedia.'
                : 'Coba kata kunci atau kategori lain. Hanya berita yang telah dipublikasikan yang ditampilkan.';
            require __DIR__ . '/../includes/empty-state.php';
            ?>
        <?php else: ?>
            <div class="row g-4">
                <?php $articleType = 'news'; $categoryMap = $categories; foreach ($articles as $article): ?>
                    <div class="col-md-6 col-lg-4"><?php require __DIR__ . '/../includes/article-card.php'; ?></div>
                <?php endforeach; ?>
            </div>
            <?php
            $paginationQuery = array_filter(['q' => $search, 'category' => $selectedCategory ?: null]);
            $paginationBase = portal_url('frontend/pages/berita.php');
            require __DIR__ . '/../includes/pagination.php';
            ?>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
