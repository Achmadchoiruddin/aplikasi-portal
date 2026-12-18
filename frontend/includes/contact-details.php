<?php
$contactAddress = portal_setting('address');
$contactPhone = portal_setting('phone');
$contactEmail = portal_setting('email', 'kuacigeulispdg@gmail.com');
$contactHours = portal_setting('office_hours');
$hasContactDetails = $contactAddress !== '' || $contactPhone !== '' || $contactEmail !== '' || $contactHours !== '';
?>
<?php if (!$hasContactDetails): ?>
    <?php $emptyTitle = 'Informasi kantor belum tersedia'; $emptyMessage = 'Alamat, nomor telepon, email, atau jam layanan akan tampil setelah datanya diatur oleh pengelola portal.'; require __DIR__ . '/empty-state.php'; ?>
<?php else: ?>
    <div class="row g-3">
        <?php if ($contactAddress !== ''): ?>
            <div class="col-md-6">
                <article class="office-card">
                    <i class="bi bi-geo-alt" aria-hidden="true"></i>
                    <h2>Kantor Urusan Agama (KUA) Cigeulis</h2>
                    <p><?= nl2br(portal_e($contactAddress)) ?></p>
                </article>
            </div>
        <?php endif; ?>
        <?php if ($contactPhone !== ''): ?>
            <div class="col-md-6">
                <article class="office-card">
                    <i class="bi bi-telephone" aria-hidden="true"></i>
                    <h2>Telepon</h2>
                    <p><a href="tel:<?= portal_e(preg_replace('/[^0-9+]/', '', $contactPhone)) ?>"><?= portal_e($contactPhone) ?></a></p>
                </article>
            </div>
        <?php endif; ?>
        <?php if ($contactEmail !== ''): ?>
            <div class="col-md-6">
                <article class="office-card">
                    <i class="bi bi-envelope" aria-hidden="true"></i>
                    <h2>Email</h2>
                    <p><a href="mailto:<?= portal_e($contactEmail) ?>"><?= portal_e($contactEmail) ?></a></p>
                </article>
            </div>
        <?php endif; ?>
        <?php if ($contactHours !== ''): ?>
            <div class="col-md-6">
                <article class="office-card">
                    <i class="bi bi-clock" aria-hidden="true"></i>
                    <h2>Jam pelayanan</h2>
                    <p><?= nl2br(portal_e($contactHours)) ?></p>
                </article>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
