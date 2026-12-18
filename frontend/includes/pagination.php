<?php if (!empty($pagination) && ($pagination['pages'] ?? 0) > 1): ?>
    <nav aria-label="Navigasi halaman" class="mt-4">
        <ul class="pagination justify-content-center flex-wrap">
            <?php for ($pageNumber = 1; $pageNumber <= $pagination['pages']; $pageNumber++): ?>
                <?php $pageQuery = $paginationQuery ?? []; $pageQuery['page'] = $pageNumber; ?>
                <li class="page-item <?= $pageNumber === (int) $pagination['page'] ? 'active' : '' ?>">
                    <a class="page-link" href="<?= portal_e($paginationBase . '?' . http_build_query($pageQuery)) ?>"
                       <?= $pageNumber === (int) $pagination['page'] ? 'aria-current="page"' : '' ?>>
                        <?= $pageNumber ?>
                    </a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>
