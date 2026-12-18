<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$albumId = filter_var($_GET['album'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$selectedAlbum = $albumId === false || $albumId === null
    ? null
    : portal_detail(fn() => (new \Portal\Backend\Documentation\DocumentationController($portalPdo))->publicAlbum($albumId));
if ($albumId !== false && $albumId !== null && !$selectedAlbum) {
    http_response_code(portal_database_available() ? 404 : 503);
}

$page = portal_query_page();
$search = portal_query_string('q');
$selectedCategory = filter_var($_GET['category'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$albums = null;
$pagination = null;
$categories = portal_categories('documentation');
if (!$selectedAlbum && $albumId === null && portal_database_available()) {
    $query = ['page' => $page, 'limit' => 9, 'search' => $search];
    if ($selectedCategory !== false && $selectedCategory !== null) {
        $query['category_id'] = $selectedCategory;
    }
    $response = portal_fetch_response(
        fn() => (new \Portal\Backend\Documentation\DocumentationController($portalPdo))->publicAlbums($query)
    );
    $albums = $response['data'] ?? null;
    $pagination = $response['meta']['pagination'] ?? null;
}

$albumPreviews = [];
foreach (($albums ?? []) as $album) {
    $albumDetail = portal_fetch(
        fn() => (new \Portal\Backend\Documentation\DocumentationController($portalPdo))
            ->publicAlbum((int) $album['id'])
    );
    $albumPreviews[] = [
        'album' => $album,
        'photos' => $albumDetail['photos'] ?? [],
    ];
}

$pageTitle = $selectedAlbum['title'] ?? 'Dokumentasi';
$pageDescription = $selectedAlbum['description'] ?? 'Galeri dokumentasi kegiatan KUA Cigeulis.';
$activePage = 'dokumentasi';
$pageHeading = $selectedAlbum ? $selectedAlbum['title'] : 'Dokumentasi kegiatan';
$pageLead = $selectedAlbum
    ? ($selectedAlbum['description'] ?? 'Foto kegiatan yang telah dipublikasikan.')
    : 'Jelajahi album foto kegiatan yang telah dipublikasikan.';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/page-hero.php';
?>
<section class="section-space">
    <div class="container">
        <?php if ($selectedAlbum): ?>
            <nav aria-label="breadcrumb" class="mb-3">
                <a class="section-link" href="<?= portal_e(portal_url('frontend/pages/dokumentasi.php')) ?>"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke semua album</a>
            </nav>
            <div class="article-meta mb-4">
                <?php if (!empty($selectedAlbum['event_date'])): ?><span><i class="bi bi-calendar3 me-1" aria-hidden="true"></i><?= portal_e(portal_format_date($selectedAlbum['event_date'])) ?></span><?php endif; ?>
                <span><i class="bi bi-images me-1" aria-hidden="true"></i><?= count($selectedAlbum['photos'] ?? []) ?> foto</span>
            </div>
            <?php if (empty($selectedAlbum['photos'])): ?>
                <?php $emptyTitle = 'Album belum memiliki foto'; $emptyMessage = 'Foto untuk album ini akan muncul setelah tersedia.'; require __DIR__ . '/../includes/empty-state.php'; ?>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($selectedAlbum['photos'] as $photo):
                        $photoUrl = portal_image_url($photo['filename'] ?? null);
                        $caption = $photo['caption'] ?: $selectedAlbum['title'];
                        ?>
                        <div class="col-6 col-lg-4">
                            <?php if ($photoUrl): ?>
                                <button class="gallery-photo" type="button" data-bs-toggle="modal" data-bs-target="#photoLightbox"
                                        data-lightbox-src="<?= portal_e($photoUrl) ?>" data-lightbox-caption="<?= portal_e($caption) ?>">
                                    <img src="<?= portal_e($photoUrl) ?>" alt="<?= portal_e($caption) ?>" loading="lazy" data-fallback>
                                    <span data-image-placeholder hidden><i class="bi bi-image" aria-hidden="true"></i></span>
                                </button>
                            <?php else: ?>
                                <div class="gallery-photo d-grid align-items-center justify-content-center text-success"><i class="bi bi-image" aria-hidden="true"></i></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php elseif ($albumId !== false && $albumId !== null): ?>
            <?php $emptyTitle = portal_database_available() ? 'Album tidak ditemukan' : 'Album belum dapat dimuat'; $emptyMessage = portal_database_available() ? 'Album ini tidak tersedia atau belum dipublikasikan.' : 'Silakan coba kembali setelah koneksi database tersedia.'; require __DIR__ . '/../includes/empty-state.php'; ?>
            <a class="btn btn-outline-forest mt-3" href="<?= portal_e(portal_url('frontend/pages/dokumentasi.php')) ?>">Lihat semua album</a>
        <?php else: ?>
            <form class="filter-panel mb-4" method="get" action="<?= portal_e(portal_url('frontend/pages/dokumentasi.php')) ?>">
                <div class="row g-2 align-items-center">
                    <div class="col-lg-7">
                        <label class="visually-hidden" for="albumSearch">Cari album</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-search" aria-hidden="true"></i></span>
                            <input class="form-control border-start-0" id="albumSearch" name="q" value="<?= portal_e($search) ?>" placeholder="Cari album dokumentasi">
                        </div>
                    </div>
                    <div class="col-sm-8 col-lg-3">
                        <label class="visually-hidden" for="albumCategory">Kategori dokumentasi</label>
                        <select class="form-select" id="albumCategory" name="category">
                            <option value="">Semua kategori</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= (int) $category['id'] ?>" <?= (int) $selectedCategory === (int) $category['id'] ? 'selected' : '' ?>><?= portal_e($category['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-4 col-lg-2 d-grid"><button class="btn btn-forest" type="submit">Cari album</button></div>
                </div>
            </form>
            <?php if ($albums === null || $albums === []): ?>
                <?php
                $emptyTitle = $albums === null ? 'Dokumentasi belum dapat dimuat' : 'Album tidak ditemukan';
                $emptyMessage = $albums === null
                    ? 'Album akan tersedia setelah koneksi database aktif.'
                    : 'Coba kata kunci atau kategori lain. Hanya album yang telah dipublikasikan yang ditampilkan.';
                require __DIR__ . '/../includes/empty-state.php';
                ?>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($albumPreviews as $preview):
                        $album = $preview['album'];
                        $firstPhoto = $preview['photos'][0] ?? null;
                        $cover = portal_image_url($firstPhoto['filename'] ?? null);
                        ?>
                        <div class="col-sm-6 col-lg-4">
                            <a class="album-card d-block text-decoration-none" href="<?= portal_e(portal_url('frontend/pages/dokumentasi.php?album=' . (int) $album['id'])) ?>">
                                <div class="album-cover">
                                    <?php if ($cover): ?><img src="<?= portal_e($cover) ?>" alt="" loading="lazy" data-fallback><?php endif; ?>
                                    <span class="article-placeholder" data-image-placeholder <?= $cover ? 'hidden' : '' ?>><i class="bi bi-images" aria-hidden="true"></i></span>
                                    <span class="album-count"><i class="bi bi-image me-1" aria-hidden="true"></i><?= count($preview['photos']) ?> foto</span>
                                </div>
                                <div class="album-content">
                                    <?php if (!empty($album['event_date'])): ?><div class="article-meta"><span><i class="bi bi-calendar3 me-1" aria-hidden="true"></i><?= portal_e(portal_format_date($album['event_date'])) ?></span></div><?php endif; ?>
                                    <h2 class="h5 text-dark mb-2"><?= portal_e($album['title']) ?></h2>
                                    <p class="article-excerpt mb-0"><?= portal_e($album['description'] ?? '') ?></p>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php
                $paginationQuery = array_filter(['q' => $search, 'category' => $selectedCategory ?: null]);
                $paginationBase = portal_url('frontend/pages/dokumentasi.php');
                require __DIR__ . '/../includes/pagination.php';
                ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/../includes/lightbox.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
