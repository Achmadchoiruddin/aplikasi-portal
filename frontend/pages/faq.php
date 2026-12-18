<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$response = portal_fetch_response(
    fn() => (new \Portal\Backend\Faqs\FaqController($portalPdo))->publicIndex(['page' => 1, 'limit' => 100])
);
$faqs = $response['data'] ?? null;
$pageTitle = 'Informasi Kontak';
$pageDescription = 'Informasi kontak KUA Cigeulis yang tersedia.';
$activePage = 'faq';
$pageHeading = 'Informasi Kontak KUA Cigeulis';
$pageLead = 'Informasi alamat dan saluran komunikasi KUA Cigeulis.';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/page-hero.php';
?>
<section class="section-space">
    <div class="container">
        <div class="row g-5">
            <?php if ($faqs !== null && $faqs !== []): ?>
            <div class="col-lg-7">
                <span class="eyebrow">Bantuan informasi</span>
                <h2 class="section-title mb-4">Pertanyaan yang sering diajukan</h2>
                    <div class="accordion" id="faqList">
                        <?php foreach ($faqs as $index => $faq): ?>
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button <?= $index > 0 ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#faqItem<?= (int) $faq['id'] ?>" aria-expanded="<?= $index === 0 ? 'true' : 'false' ?>">
                                        <?= portal_e($faq['question']) ?>
                                    </button>
                                </h3>
                                <div id="faqItem<?= (int) $faq['id'] ?>" class="accordion-collapse collapse <?= $index === 0 ? 'show' : '' ?>" data-bs-parent="#faqList">
                                    <div class="accordion-body"><?= nl2br(portal_e($faq['answer'])) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
            </div>
            <?php endif; ?>
            <div class="<?= $faqs !== null && $faqs !== [] ? 'col-lg-5' : 'col-12' ?>">
                <span class="eyebrow">Hubungi kantor</span>
                <h2 class="section-title mb-4">Informasi kontak</h2>
                <?php require __DIR__ . '/../includes/contact-details.php'; ?>
            </div>
        </div>
    </div>
</section>
<section class="section-space section-tint">
    <div class="container">
        <?php require __DIR__ . '/../includes/whatsapp-officers.php'; ?>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
