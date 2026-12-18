<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$page = portal_query_page();
$search = portal_query_string('q');
$selectedCategory = filter_var($_GET['category'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$query = ['page' => $page, 'limit' => 12, 'search' => $search];
if ($selectedCategory !== false && $selectedCategory !== null) {
    $query['category_id'] = $selectedCategory;
}
$serviceResponse = portal_fetch_response(
    fn() => (new \Portal\Backend\Services\ServiceController($portalPdo))->publicIndex($query)
);
$services = $serviceResponse['data'] ?? null;
$pagination = $serviceResponse['meta']['pagination'] ?? null;
$categories = portal_categories('service');
$pageTitle = 'Layanan Digital';
$pageDescription = 'Temukan akses layanan digital yang tersedia melalui Portal KUA Cigeulis.';
$activePage = 'layanan';
$pageHeading = 'Layanan digital';
$pageLead = 'Temukan layanan yang Anda perlukan dan lanjutkan ke situs resmi penyedia layanan.';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/page-hero.php';
?>
<section class="section-space">
    <div class="container">
        <form class="filter-panel mb-4" method="get" action="<?= portal_e(portal_url('frontend/pages/layanan.php')) ?>">
            <div class="row g-2 align-items-center">
                <div class="col-lg-6">
                    <label class="visually-hidden" for="serviceSearch">Cari layanan</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input class="form-control border-start-0" id="serviceSearch" name="q" value="<?= portal_e($search) ?>" placeholder="Cari nama atau deskripsi layanan">
                    </div>
                </div>
                <div class="col-sm-8 col-lg-4">
                    <label class="visually-hidden" for="serviceCategory">Kategori layanan</label>
                    <select class="form-select" id="serviceCategory" name="category">
                        <option value="">Semua kategori</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>" <?= (int) $selectedCategory === (int) $category['id'] ? 'selected' : '' ?>><?= portal_e($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-4 col-lg-2 d-grid"><button class="btn btn-forest" type="submit">Cari layanan</button></div>
            </div>
        </form>

        <?php if ($services === null || $services === []): ?>
            <?php
            $emptyTitle = $services === null ? 'Layanan belum dapat dimuat' : 'Layanan tidak ditemukan';
            $emptyMessage = $services === null
                ? 'Data layanan akan tersedia setelah koneksi database aktif.'
                : 'Coba kata kunci atau kategori lain. Layanan yang tersedia akan muncul di halaman ini.';
            require __DIR__ . '/../includes/empty-state.php';
            ?>
        <?php else: ?>
            <p class="text-secondary small mb-3"><?= (int) ($pagination['total'] ?? count($services)) ?> layanan tersedia</p>
            <div class="row g-3">
                <?php foreach ($services as $service):
                    $categoryName = portal_category_name($categories, $service['category_id']);
                    $externalUrl = portal_external_url($service['url']);
                    $logo = portal_image_url($service['logo'] ?? null);
                    ?>
                    <div class="col-sm-6 col-lg-4">
                        <article class="service-card">
                            <div class="card-body">
                                <span class="service-icon">
                                    <?php if ($logo): ?>
                                        <img src="<?= portal_e($logo) ?>" alt="" loading="lazy" data-fallback>
                                        <i class="bi <?= portal_e(portal_service_icon($categoryName)) ?>" aria-hidden="true" data-image-placeholder hidden></i>
                                    <?php else: ?>
                                        <i class="bi <?= portal_e(portal_service_icon($categoryName)) ?>" aria-hidden="true"></i>
                                    <?php endif; ?>
                                </span>
                                <?php if ($categoryName !== ''): ?><span class="service-category"><?= portal_e($categoryName) ?></span><?php endif; ?>
                                <h2 class="h3"><?= portal_e($service['name']) ?></h2>
                                <p class="service-description"><?= portal_e($service['description']) ?></p>
                                <?php if ($externalUrl): ?>
                                    <div class="service-url"><?= portal_e(parse_url($externalUrl, PHP_URL_HOST)) ?></div>
                                    <a class="service-open" href="<?= portal_e($externalUrl) ?>" target="_blank" rel="noopener noreferrer">
                                        Buka layanan <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="text-secondary small">Tautan layanan belum tersedia.</span>
                                <?php endif; ?>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php
            $paginationQuery = array_filter(['q' => $search, 'category' => $selectedCategory ?: null]);
            $paginationBase = portal_url('frontend/pages/layanan.php');
            require __DIR__ . '/../includes/pagination.php';
            ?>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
