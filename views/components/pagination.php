<?php /** Data: $paginator (App\Core\Paginator). */ ?>
<?php if ($paginator->hasPages()): ?>
    <nav role="navigation" aria-label="Pagination" class="mt-10 flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm">Showing <?= $paginator->firstItem() ?>–<?= $paginator->lastItem() ?> of <?= $paginator->total() ?></p>
        <ul class="flex flex-wrap items-center gap-1">
            <li>
                <?php if ($paginator->onFirstPage()): ?>
                    <span class="inline-flex h-10 items-center gap-1 rounded-md px-3 text-sm text-slate/50" aria-disabled="true"><?= icon('chevron-left', 'h-4 w-4') ?> Previous</span>
                <?php else: ?>
                    <a href="<?= e($paginator->previousPageUrl()) ?>" rel="prev" class="inline-flex h-10 items-center gap-1 rounded-md border border-navy/15 px-3 text-sm font-semibold no-underline hover:bg-sky"><?= icon('chevron-left', 'h-4 w-4') ?> Previous</a>
                <?php endif ?>
            </li>
            <?php foreach ($paginator->elements() as $page): ?>
                <?php if ($page === '...'): ?>
                    <li><span class="px-2">…</span></li>
                <?php elseif ($page === $paginator->currentPage): ?>
                    <li><span aria-current="page" class="inline-flex h-10 min-w-10 items-center justify-center rounded-md bg-navy px-3 text-sm font-semibold text-white"><?= $page ?></span></li>
                <?php else: ?>
                    <li><a href="<?= e($paginator->url($page)) ?>" class="inline-flex h-10 min-w-10 items-center justify-center rounded-md border border-navy/15 px-3 text-sm font-semibold no-underline hover:bg-sky" aria-label="Go to page <?= $page ?>"><?= $page ?></a></li>
                <?php endif ?>
            <?php endforeach ?>
            <li>
                <?php if ($paginator->hasMorePages()): ?>
                    <a href="<?= e($paginator->nextPageUrl()) ?>" rel="next" class="inline-flex h-10 items-center gap-1 rounded-md border border-navy/15 px-3 text-sm font-semibold no-underline hover:bg-sky">Next <?= icon('chevron-right', 'h-4 w-4') ?></a>
                <?php else: ?>
                    <span class="inline-flex h-10 items-center gap-1 rounded-md px-3 text-sm text-slate/50" aria-disabled="true">Next <?= icon('chevron-right', 'h-4 w-4') ?></span>
                <?php endif ?>
            </li>
        </ul>
    </nav>
<?php endif ?>
