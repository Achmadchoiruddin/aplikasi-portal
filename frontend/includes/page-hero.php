<section class="page-hero">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= portal_e(portal_url()) ?>">Beranda</a></li>
                <?php if (!empty($pageBreadcrumb)): ?><li class="breadcrumb-item"><a href="<?= portal_e($pageBreadcrumb['url']) ?>"><?= portal_e($pageBreadcrumb['label']) ?></a></li><?php endif; ?>
                <li class="breadcrumb-item active" aria-current="page"><?= portal_e($pageHeading) ?></li>
            </ol>
        </nav>
        <h1><?= portal_e($pageHeading) ?></h1>
        <?php if (!empty($pageLead)): ?><p><?= portal_e($pageLead) ?></p><?php endif; ?>
    </div>
</section>
