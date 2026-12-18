<?php
$articleType = $articleType ?? 'news';
$articleTitle = $article['title'] ?? '';
$articleDate = $article['published_at'] ?? null;
$articleSummary = $article['summary'] ?? '';
$articleImage = portal_image_url($article['thumbnail'] ?? null);
$articleCategory = portal_category_name($categoryMap ?? [], $article['category_id'] ?? null);
$detailPage = $articleType === 'education' ? 'detail-edukasi.php' : 'detail-berita.php';
?>
<article class="content-card">
    <a class="article-media text-decoration-none" href="<?= portal_e(portal_url('frontend/pages/' . $detailPage . '?id=' . (int) $article['id'])) ?>" aria-label="Baca <?= portal_e($articleTitle) ?>">
        <?php if ($articleImage): ?>
            <img src="<?= portal_e($articleImage) ?>" alt="" loading="lazy" data-fallback>
        <?php endif; ?>
        <span class="article-placeholder" data-image-placeholder <?= $articleImage ? 'hidden' : '' ?>><i class="bi bi-journal-text" aria-hidden="true"></i></span>
    </a>
    <div class="card-body">
        <?php if ($articleCategory !== ''): ?><span class="article-category"><?= portal_e($articleCategory) ?></span><?php endif; ?>
        <div class="article-meta">
            <?php if ($articleDate): ?><span><i class="bi bi-calendar3 me-1" aria-hidden="true"></i><?= portal_e(portal_format_date($articleDate)) ?></span><?php endif; ?>
        </div>
        <h3><?= portal_e($articleTitle) ?></h3>
        <p class="article-excerpt"><?= portal_e($articleSummary) ?></p>
        <a class="article-read" href="<?= portal_e(portal_url('frontend/pages/' . $detailPage . '?id=' . (int) $article['id'])) ?>">
            Baca selengkapnya <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
    </div>
</article>
