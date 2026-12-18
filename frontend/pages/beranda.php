<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$serviceResponse = portal_fetch_response(
    fn() => (new \Portal\Backend\Services\ServiceController($portalPdo))
        ->publicIndex(['page' => 1, 'limit' => 6])
);
$newsResponse = portal_fetch_response(
    fn() => (new \Portal\Backend\News\NewsController($portalPdo))
        ->publicIndex(['page' => 1, 'limit' => 3])
);
$educationResponse = portal_fetch_response(
    fn() => (new \Portal\Backend\Education\EducationController($portalPdo))
        ->publicIndex(['page' => 1, 'limit' => 3])
);
$albumResponse = portal_fetch_response(
    fn() => (new \Portal\Backend\Documentation\DocumentationController($portalPdo))
        ->publicAlbums(['page' => 1, 'limit' => 3])
);
$faqResponse = portal_fetch_response(
    fn() => (new \Portal\Backend\Faqs\FaqController($portalPdo))
        ->publicIndex(['page' => 1, 'limit' => 4])
);

$services = $serviceResponse['data'] ?? null;
$news = $newsResponse['data'] ?? null;
$education = $educationResponse['data'] ?? null;
$albums = $albumResponse['data'] ?? null;
$faqs = $faqResponse['data'] ?? null;
$serviceCategories = portal_categories('service');
$newsCategories = portal_categories('news');
$educationCategories = portal_categories('education');
$heroImage = portal_image_url(portal_setting('home_hero_image'));

$albumPreviews = [];
foreach (($albums ?? []) as $album) {
    $albumDetail = portal_fetch(
        fn() => (new \Portal\Backend\Documentation\DocumentationController($portalPdo))
            ->publicAlbum((int) $album['id'])
    );
    $albumPreviews[] = [
        'album' => $album,
        'photo' => $albumDetail['photos'][0] ?? null,
        'photo_count' => count($albumDetail['photos'] ?? []),
    ];
}

$pageTitle = 'Beranda';
$activePage = 'beranda';
require __DIR__ . '/../includes/header.php';
?>
<section class="hero-section<?= $heroImage !== null ? ' hero-section-photo' : '' ?>"<?= $heroImage !== null ? ' style="--hero-background-image: url(\'' . portal_e($heroImage) . '\')"' : '' ?>>
    <div class="container hero-content">
        <div class="row align-items-center">
            <div class="col-12 hero-copy-column">
                <span class="eyebrow">Portal layanan masyarakat</span>
                <h1 class="hero-title">Portal Gateway<br><span>KUA Cigeulis</span></h1>
                <p class="hero-copy"><?= portal_e(portal_setting('portal_description', 'Akses informasi dan layanan digital KUA Cigeulis melalui satu portal.')) ?></p>
                <div class="hero-actions">
                    <a class="btn btn-gold" href="<?= portal_e(portal_url('frontend/pages/layanan.php')) ?>">
                        Jelajahi layanan <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                    </a>
                    <a class="btn btn-outline-light" href="<?= portal_e(portal_url('frontend/pages/profil.php')) ?>">Mengenal KUA</a>
                </div>
                <div class="row g-3 hero-stat-row">
                    <div class="col-auto"><div class="hero-stat"><i class="bi bi-grid-1x2 hero-stat-icon" aria-hidden="true"></i><span><strong><?= (int) ($serviceResponse['meta']['pagination']['total'] ?? 0) ?></strong>Layanan digital</span></div></div>
                    <div class="col-auto"><div class="hero-stat"><i class="bi bi-journal-richtext hero-stat-icon" aria-hidden="true"></i><span><strong><?= (int) ($newsResponse['meta']['pagination']['total'] ?? 0) ?></strong>Berita terbit</span></div></div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-space">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 section-heading">
            <div>
                <span class="eyebrow">Akses praktis</span>
                <h2 class="section-title">Layanan digital</h2>
                <p class="section-intro">Pilih layanan untuk menuju situs resmi penyedia layanan terkait.</p>
            </div>
            <a class="section-link" href="<?= portal_e(portal_url('frontend/pages/layanan.php')) ?>">Semua layanan <i class="bi bi-arrow-right"></i></a>
        </div>
        <?php if ($services === null || $services === []): ?>
            <?php $emptyTitle = $services === null ? 'Layanan belum dapat dimuat' : 'Belum ada layanan tersedia'; $emptyMessage = $services === null ? 'Data layanan akan muncul setelah koneksi database tersedia.' : 'Layanan digital akan ditampilkan di sini setelah dipublikasikan.'; require __DIR__ . '/../includes/empty-state.php'; ?>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($services as $service):
                    $categoryName = portal_category_name($serviceCategories, $service['category_id']);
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
                                <h3><?= portal_e($service['name']) ?></h3>
                                <p class="service-description"><?= portal_e($service['description']) ?></p>
                                <?php if ($externalUrl): ?>
                                    <div class="service-url"><?= portal_e(parse_url($externalUrl, PHP_URL_HOST)) ?></div>
                                    <a class="service-open" href="<?= portal_e($externalUrl) ?>" target="_blank" rel="noopener noreferrer">
                                        Buka layanan <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section-space section-tint">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 section-heading">
            <div><span class="eyebrow">Kabar terkini</span><h2 class="section-title">Berita KUA</h2><p class="section-intro">Informasi dan kabar terbaru yang diterbitkan untuk masyarakat.</p></div>
            <a class="section-link" href="<?= portal_e(portal_url('frontend/pages/berita.php')) ?>">Lihat semua berita <i class="bi bi-arrow-right"></i></a>
        </div>
        <?php if ($news === null || $news === []): ?>
            <?php $emptyTitle = $news === null ? 'Berita belum dapat dimuat' : 'Belum ada berita terbit'; $emptyMessage = $news === null ? 'Silakan coba kembali setelah koneksi database tersedia.' : 'Berita yang telah diterbitkan akan muncul di bagian ini.'; require __DIR__ . '/../includes/empty-state.php'; ?>
        <?php else: ?>
            <div class="row g-4">
                <?php $articleType = 'news'; $categoryMap = $newsCategories; foreach ($news as $article): ?>
                    <div class="col-md-6 col-lg-4"><?php require __DIR__ . '/../includes/article-card.php'; ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section-space">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 section-heading">
            <div><span class="eyebrow">Bekal pengetahuan</span><h2 class="section-title">Edukasi masyarakat</h2><p class="section-intro">Materi edukasi yang tersedia dari pengelola portal.</p></div>
            <a class="section-link" href="<?= portal_e(portal_url('frontend/pages/edukasi.php')) ?>">Jelajahi edukasi <i class="bi bi-arrow-right"></i></a>
        </div>
        <?php if ($education === null || $education === []): ?>
            <?php $emptyTitle = $education === null ? 'Materi belum dapat dimuat' : 'Belum ada materi edukasi terbit'; $emptyMessage = $education === null ? 'Silakan coba kembali setelah koneksi database tersedia.' : 'Materi yang telah diterbitkan akan muncul di bagian ini.'; require __DIR__ . '/../includes/empty-state.php'; ?>
        <?php else: ?>
            <div class="row g-4">
                <?php $articleType = 'education'; $categoryMap = $educationCategories; foreach ($education as $article): ?>
                    <div class="col-md-6 col-lg-4"><?php require __DIR__ . '/../includes/article-card.php'; ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section-space section-tint">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 section-heading">
            <div><span class="eyebrow">Momen kegiatan</span><h2 class="section-title">Dokumentasi</h2><p class="section-intro">Album kegiatan yang telah dipublikasikan.</p></div>
            <a class="section-link" href="<?= portal_e(portal_url('frontend/pages/dokumentasi.php')) ?>">Buka galeri <i class="bi bi-arrow-right"></i></a>
        </div>
        <?php if ($albums === null || $albums === []): ?>
            <?php $emptyTitle = $albums === null ? 'Dokumentasi belum dapat dimuat' : 'Belum ada album terbit'; $emptyMessage = $albums === null ? 'Silakan coba kembali setelah koneksi database tersedia.' : 'Album kegiatan yang dipublikasikan akan muncul di sini.'; require __DIR__ . '/../includes/empty-state.php'; ?>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($albumPreviews as $preview):
                    $cover = portal_image_url($preview['photo']['filename'] ?? null);
                    ?>
                    <div class="col-sm-6 col-lg-4">
                        <a class="album-card d-block text-decoration-none" href="<?= portal_e(portal_url('frontend/pages/dokumentasi.php?album=' . (int) $preview['album']['id'])) ?>">
                            <div class="album-cover">
                                <?php if ($cover): ?><img src="<?= portal_e($cover) ?>" alt="" loading="lazy" data-fallback><?php endif; ?>
                                <span data-image-placeholder <?= $cover ? 'hidden' : '' ?>><i class="bi bi-images" aria-hidden="true"></i></span>
                                <span class="album-count"><i class="bi bi-image me-1" aria-hidden="true"></i><?= (int) $preview['photo_count'] ?> foto</span>
                            </div>
                            <div class="album-content">
                                <?php if (!empty($preview['album']['event_date'])): ?><div class="article-meta"><span><i class="bi bi-calendar3 me-1" aria-hidden="true"></i><?= portal_e(portal_format_date($preview['album']['event_date'])) ?></span></div><?php endif; ?>
                                <h3 class="h5 text-dark mb-2"><?= portal_e($preview['album']['title']) ?></h3>
                                <p class="article-excerpt mb-0"><?= portal_e($preview['album']['description'] ?? '') ?></p>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($faqs !== null && $faqs !== []): ?>
<section class="section-space">
    <div class="container">
        <div class="row align-items-start g-4">
            <div class="col-lg-4">
                <span class="eyebrow">Informasi cepat</span>
                <h2 class="section-title">Pertanyaan umum</h2>
                <p class="section-intro">Jawaban dari informasi yang telah disediakan pengelola portal.</p>
                <a class="section-link mt-3" href="<?= portal_e(portal_url('frontend/pages/faq.php')) ?>">Semua FAQ & kontak <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="col-lg-8">
                <div class="accordion" id="homeFaq">
                    <?php foreach ($faqs as $index => $faq): ?>
                        <div class="accordion-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button <?= $index > 0 ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#homeFaq<?= (int) $faq['id'] ?>" aria-expanded="<?= $index === 0 ? 'true' : 'false' ?>">
                                    <?= portal_e($faq['question']) ?>
                                </button>
                            </h3>
                            <div id="homeFaq<?= (int) $faq['id'] ?>" class="accordion-collapse collapse <?= $index === 0 ? 'show' : '' ?>" data-bs-parent="#homeFaq">
                                <div class="accordion-body"><?= nl2br(portal_e($faq['answer'])) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="feature-band mt-5">
            <div class="feature-band-content">
                <span class="eyebrow">Mudah dijangkau</span>
                <h2 class="mt-3">Mulai dari layanan yang Anda butuhkan</h2>
                <p>Gunakan pencarian dan kategori untuk menemukan pintasan ke layanan digital yang tersedia.</p>
                <a class="btn btn-gold" href="<?= portal_e(portal_url('frontend/pages/layanan.php')) ?>">Cari layanan <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
