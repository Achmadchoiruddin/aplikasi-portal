<?php
$whatsappOfficers = [
    [
        'name' => 'RUDI SANURI, S.H.I',
        'phone' => '6281910884539',
        'url' => 'https://wa.me/6281910884539?text=Assalamualaikum%2C%20saya%20ingin%20bertanya%20mengenai%20pelayanan%20KUA%20Cigeulis',
    ],
    [
        'name' => 'NURUL FAZRI, S.H.',
        'phone' => '6285959638663',
        'url' => 'https://wa.me/6285959638663?text=Assalamualaikum%2C%20saya%20ingin%20bertanya%20mengenai%20pelayanan%20KUA%20Cigeulis',
    ],
    [
        'name' => 'SAEFUL HIDAYAT, S.Pd.I',
        'phone' => '6285216583322',
        'url' => 'https://wa.me/6285216583322?text=Assalamualaikum%2C%20saya%20ingin%20bertanya%20mengenai%20pelayanan%20KUA%20Cigeulis',
    ],
];
?>
<div class="whatsapp-officers">
    <div class="whatsapp-officers-heading">
        <span class="eyebrow">Kontak langsung</span>
        <h2 class="section-title">Hubungi Petugas KUA Cigeulis</h2>
        <p class="section-intro">Silakan pilih petugas yang ingin Anda hubungi melalui WhatsApp untuk mendapatkan informasi dan bantuan pelayanan.</p>
    </div>
    <div class="row g-3 g-lg-4 justify-content-center">
        <?php foreach ($whatsappOfficers as $officer): ?>
            <div class="col-sm-6 col-lg-4">
                <article class="officer-card">
                    <div class="officer-icon" aria-hidden="true">
                        <i class="bi bi-whatsapp"></i>
                    </div>
                    <h3><?= portal_e($officer['name']) ?></h3>
                    <p>Petugas KUA Cigeulis</p>
                    <a class="btn btn-whatsapp px-3 py-2" href="<?= portal_e($officer['url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Hubungi <?= portal_e($officer['name']) ?> melalui WhatsApp">
                        <i class="bi bi-whatsapp" aria-hidden="true"></i>
                        Hubungi via WhatsApp
                    </a>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
</div>
