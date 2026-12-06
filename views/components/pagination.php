<?php
/**
 * Page links for a list: "Showing 1–7 of 20", Previous, 1 2 3 … , Next. Data: $paginator (App\Core\Paginator).
 * Styled by .ie-pager in site.css (loaded on public and admin pages). Links keep the current filters.
 */
?>
<?php if ($paginator->hasPages()): ?>
    <nav role="navigation" aria-label="Pagination" class="ie-pager">
        <p class="ie-pager__info">Showing <strong><?= $paginator->firstItem() ?>–<?= $paginator->lastItem() ?></strong> of <strong><?= $paginator->total() ?></strong></p>
        <ul class="ie-pager__list">
            <li>
                <?php if ($paginator->onFirstPage()): ?>
                    <span class="ie-pager__step" aria-disabled="true"><?= icon('chevron-left', '') ?> <span>Previous</span></span>
                <?php else: ?>
                    <a href="<?= e($paginator->previousPageUrl()) ?>" rel="prev" class="ie-pager__step"><?= icon('chevron-left', '') ?> <span>Previous</span></a>
                <?php endif ?>
            </li>
            <?php foreach ($paginator->elements() as $page): ?>
                <?php if ($page === '...'): ?>
                    <li><span class="ie-pager__gap" aria-hidden="true">…</span></li>
                <?php elseif ($page === $paginator->currentPage): ?>
                    <li><span class="ie-pager__num is-current" aria-current="page" aria-label="Page <?= $page ?>, current page"><?= $page ?></span></li>
                <?php else: ?>
                    <li><a href="<?= e($paginator->url($page)) ?>" class="ie-pager__num" aria-label="Go to page <?= $page ?>"><?= $page ?></a></li>
                <?php endif ?>
            <?php endforeach ?>
            <li>
                <?php if ($paginator->hasMorePages()): ?>
                    <a href="<?= e($paginator->nextPageUrl()) ?>" rel="next" class="ie-pager__step"><span>Next</span> <?= icon('chevron-right', '') ?></a>
                <?php else: ?>
                    <span class="ie-pager__step" aria-disabled="true"><span>Next</span> <?= icon('chevron-right', '') ?></span>
                <?php endif ?>
            </li>
        </ul>
    </nav>
<?php endif ?>
