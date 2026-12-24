<?php
$address = portal_setting('address');
$phone = portal_setting('phone');
$email = portal_setting('email', 'kuacigeulispdg@gmail.com');
$facebook = portal_setting('facebook_url');
$instagram = portal_setting('instagram_url');
?>
</main>
<footer class="site-footer">
    <div class="container">
        <div class="row g-4 py-5">
            <div class="col-lg-5">
                <a class="footer-brand" href="<?= portal_e(portal_url()) ?>">
                    <?php if ($portalLogo): ?>
                        <img class="brand-logo brand-logo-footer" src="<?= portal_e($portalLogo) ?>" alt="Logo Kementerian Agama Republik Indonesia">
                    <?php else: ?>
                        <span class="brand-mark brand-mark-light" aria-hidden="true"><i class="bi bi-moon-stars-fill"></i></span>
                    <?php endif; ?>
                    <span><?= portal_e(portal_setting('portal_name', 'Portal Gateway KUA Cigeulis')) ?></span>
                </a>
                <p class="footer-description mt-3">
                    <?= portal_e(portal_setting('portal_description', 'Pusat informasi dan akses layanan digital KUA Cigeulis.')) ?>
                </p>
            </div>
            <div class="col-6 col-lg-3">
                <h2 class="footer-heading">Jelajahi</h2>
                <ul class="footer-links">
                    <li><a href="<?= portal_e(portal_url('frontend/pages/layanan.php')) ?>">Layanan digital</a></li>
                    <li><a href="<?= portal_e(portal_url('frontend/pages/berita.php')) ?>">Berita</a></li>
                    <li><a href="<?= portal_e(portal_url('frontend/pages/edukasi.php')) ?>">Edukasi</a></li>
                    <li><a href="<?= portal_e(portal_url('frontend/pages/dokumentasi.php')) ?>">Dokumentasi</a></li>
                    <li><a href="<?= portal_e(portal_url('frontend/pages/petugas.php')) ?>">Data petugas</a></li>
                    <li><a href="<?= portal_e(portal_url('frontend/pages/faq.php')) ?>">FAQ & kontak</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-4">
                <h2 class="footer-heading">Informasi kantor</h2>
                <?php if ($address !== ''): ?>
                    <p class="footer-contact">
                        <i class="bi bi-geo-alt" aria-hidden="true"></i>
                        <span><?= nl2br(portal_e($address)) ?></span>
                    </p>
                <?php endif; ?>
                <?php if ($phone !== ''): ?><p class="footer-contact"><i class="bi bi-telephone" aria-hidden="true"></i><a href="tel:<?= portal_e(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= portal_e($phone) ?></a></p><?php endif; ?>
                <?php if ($email !== ''): ?><p class="footer-contact"><i class="bi bi-envelope" aria-hidden="true"></i><a href="mailto:<?= portal_e($email) ?>"><?= portal_e($email) ?></a></p><?php endif; ?>
                <?php if ($address === '' && $phone === '' && $email === ''): ?>
                    <p class="footer-muted">Informasi alamat dan kontak belum tersedia.</p>
                <?php endif; ?>
                <div class="footer-social mt-3">
                    <?php if ($facebook !== '' && filter_var($facebook, FILTER_VALIDATE_URL)): ?><a href="<?= portal_e($facebook) ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><i class="bi bi-facebook"></i></a><?php endif; ?>
                    <?php if ($instagram !== '' && filter_var($instagram, FILTER_VALIDATE_URL)): ?><a href="<?= portal_e($instagram) ?>" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><i class="bi bi-instagram"></i></a><?php endif; ?>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> <?= portal_e(portal_setting('portal_name', 'Portal Gateway KUA Cigeulis')) ?></span>
            <span>Portal informasi dan layanan masyarakat</span>
        </div>
    </div>
</footer>
<button class="back-to-top" type="button" aria-label="Kembali ke atas" data-back-to-top>
    <i class="bi bi-arrow-up" aria-hidden="true"></i>
</button>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= portal_e(portal_url('frontend/assets/js/main.js')) ?>" defer></script>
</body>
</html>
