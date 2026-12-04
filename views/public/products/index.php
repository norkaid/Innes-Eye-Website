<?php
/**
 * Product listing (Warby Parker style): plain heading, sticky filter sidebar, grid of product cards with one
 * editorial tile after the first row.
 *
 * @var App\Core\Paginator $products @var list<App\Models\ProductCategory> $categories
 * @var ?App\Models\ProductCategory $category @var string $q
 */
$this->layout('layouts/public', ['title' => 'Frames, sunglasses & lenses', 'description' => 'Browse optical frames, sunglasses, contact lenses and lenses at '.$site->get('business_name').'. Enquire about availability at your branch.']);
$arrow = '<svg class="ie-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
$total = $products->total();
$filtered = $q !== '' || $category;
$allCount = 0;
foreach ($categories as $c) {
    $allCount += (int) $c->products_count;
}
$shopOn = app(App\Services\ShopService::class)->enabled();
$editorialPic = stock_photo('people', 1);
?>
<section class="ie-pagehead">
    <div class="ie-container">
        <ol class="ie-crumbs">
            <li><a href="<?= e(route('home')) ?>">Home</a></li>
            <?php if ($category): ?>
                <li><a href="<?= e(route('products.index')) ?>">Frames &amp; lenses</a></li>
                <li aria-current="page"><?= e($category->name) ?></li>
            <?php else: ?>
                <li aria-current="page">Frames &amp; lenses</li>
            <?php endif ?>
        </ol>
        <p class="ie-eyebrow">Frames &amp; lenses</p>
        <h1 class="ie-h1"><?= $category ? e($category->name) : 'Optical catalogue' ?></h1>
        <p class="ie-lead">Browse our optical range. Availability can vary by branch – send us an enquiry and we will let you know.</p>
    </div>
</section>

<div class="ie-container">
    <div class="ie-shop">
        <aside class="ie-filters" aria-label="Product filters">
            <details class="ie-filters__group" open>
                <summary>Search</summary>
                <form method="GET" action="<?= e(route('products.index')) ?>" role="search" class="ie-search">
                    <?php if ($category): ?><input type="hidden" name="category" value="<?= e($category->slug) ?>"><?php endif ?>
                    <label for="q" class="ie-sr">Search the catalogue</label>
                    <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Name or brand" class="form-input">
                    <button class="ie-btn" type="submit"><?= icon('search', 'h-4 w-4') ?><span class="ie-sr">Search</span></button>
                </form>
            </details>
            <details class="ie-filters__group" open>
                <summary>Category</summary>
                <nav class="ie-filters__opts" aria-label="Categories">
                    <a href="<?= e(route('products.index', array_filter(['q' => $q]))) ?>" class="ie-opt" <?= ! $category ? 'aria-current="true"' : '' ?>>All products <small><?= (int) $allCount ?></small></a>
                    <?php foreach ($categories as $c): $current = $category && $category->id === $c->id; ?>
                        <a href="<?= e(route('products.index', array_filter(['category' => $c->slug, 'q' => $q]))) ?>" class="ie-opt" <?= $current ? 'aria-current="true"' : '' ?>><?= e($c->name) ?> <small><?= (int) $c->products_count ?></small></a>
                    <?php endforeach ?>
                </nav>
            </details>
            <?php if ($filtered): ?>
                <p class="ie-filters__clear"><a href="<?= e(route('products.index')) ?>" class="ie-underline ie-small">Clear filters</a></p>
            <?php endif ?>
            <p class="ie-xs ie-muted ie-filters__note">
                <?= $shopOn
                    ? 'Frames marked “Buy online” can be paid for here and collected in branch. Prices for other items are indicative and confirmed in branch.'
                    : 'This catalogue is for browsing and enquiries only – there is no online checkout. Prices, where shown, are indicative and confirmed in branch.' ?>
            </p>
        </aside>

        <div class="ie-products" aria-live="polite">
            <div class="ie-products__bar">
                <p>
                    <strong class="ie-products__count"><?= (int) $total ?> <?= $category ? ($total === 1 ? 'item' : 'items') : ($total === 1 ? 'frame' : 'frames') ?></strong>
                    <?php if ($category): ?> in <?= e($category->name) ?><?php endif ?>
                    <?php if ($q !== ''): ?> matching “<?= e($q) ?>”<?php endif ?>
                </p>
                <?php if ($products->hasPages()): ?><span class="ie-num">Page <?= (int) $products->currentPage ?> of <?= (int) $products->lastPage() ?></span><?php endif ?>
            </div>

            <?php if (! $products->isEmpty()): ?>
                <div class="ie-pgrid">
                    <?php $i = 0; foreach ($products as $product): $i++; ?>
                        <?= component('components/product-card', ['product' => $product]) ?>
                        <?php if ($i === 3 && count($products) >= 3): ?>
                            <aside class="ie-editorial" aria-label="Book an eye test">
                                <?php if ($editorialPic): ?><?= img_tag($editorialPic, '', '(min-width: 1180px) 60vw, 100vw') ?><?php endif ?>
                                <div>
                                    <p class="ie-eyebrow ie-eyebrow--light">Eye tests</p>
                                    <h2 class="ie-h3" style="margin-top:14px">New frames start with a clear prescription.</h2>
                                    <p style="margin-top:10px;color:rgba(255,255,255,.82)">Book an eye test with our optometrists before you choose.</p>
                                    <a href="<?= e(route('appointments.create')) ?>" class="ie-btn ie-btn--light">Book an eye test <?= $arrow ?></a>
                                </div>
                            </aside>
                        <?php endif ?>
                    <?php endforeach ?>
                </div>
                <?= $products->links() ?>
            <?php else: ?>
                <div class="ie-empty">
                    <?= icon('glasses', 'ie-empty__icon') ?>
                    <h2 class="ie-h3">No products found</h2>
                    <p class="ie-muted">Try another search or category.</p>
                    <?php if ($filtered): ?><a href="<?= e(route('products.index')) ?>" class="ie-btn ie-btn--ghost">Clear filters</a><?php endif ?>
                </div>
            <?php endif ?>
        </div>
    </div>
</div>
