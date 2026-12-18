<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$routes = [
    'services' => 'layanan.php',
    'news' => 'berita.php',
    'education' => 'edukasi.php',
    'faqs' => 'faq.php',
];
$type = $_GET['type'] ?? 'services';
if (!is_string($type) || !isset($routes[$type])) {
    http_response_code(404);
    $pageTitle = 'Halaman tidak ditemukan';
    $activePage = '';
    require __DIR__ . '/../includes/header.php';
    ?>
    <section class="section-space">
        <div class="container">
            <?php $emptyTitle = 'Halaman tidak ditemukan'; $emptyMessage = 'Tautan yang dibuka tidak tersedia.'; require __DIR__ . '/../includes/empty-state.php'; ?>
        </div>
    </section>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$query = $_GET;
unset($query['type']);
$destination = portal_url('frontend/pages/' . $routes[$type]);
if ($query !== []) {
    $destination .= '?' . http_build_query($query);
}
header('Location: ' . $destination, true, 302);
exit;
