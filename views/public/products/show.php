<?php
/**
 * Product page (Jimmy Fairly style): tall stacked pictures on the left, sticky panel on the right with name, price,
 * availability, the add-to-cart form (or an enquiry button) and underlined tabs.
 *
 * Below the product, a strip of the other products' pictures scrolls by itself from left to right. On large screens
 * the product area is shortened so the strip is visible without scrolling.
 *
 * @var App\Models\Product $product @var list<App\Models\Product> $others
 */
$category = $product->category;
$canBuy = $product->canBeBought();
// The cart belongs to the shop module: only offer it once its route exists.
$showCart = $canBuy && App\Core\App::router()->has('shop.cart.add');
$this->layout('layouts/public', ['title' => $product->name, 'description' => $product->short_description ?? $product->name.' – optical catalogue', 'image' => App\Services\ImageUploader::url($product->image_path)]);

$arrow = '<svg class="ie-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
$main = picture($product->image_path, $product->name, 'frames', $product->id);
// Lifestyle pictures: royalty-free stock photos, only when stock media is switched on.
$lifestyle = array_values(array_filter([stock_photo('people', $product->id), stock_photo('store', $product->id)]));
$isLens = $category->slug === 'lenses' || str_contains(strtolower((string) $category->name), 'lens');
$deliveryOn = app(App\Services\ShopService::class)->deliveryEnabled();
$status = $product->availability_status instanceof BackedEnum ? $product->availability_status : null;
$chip = $status ? ['teal' => ' ie-chip--ok', 'amber' => ' ie-chip--warn'][$status->tone()] ?? '' : '';

// Auto-scrolling strip: one "set" repeats the other products until it is wider than a large screen (~10 tiles);
// the set is printed twice and the track slides by half its width, so the loop has no visible jump.
$others ??= [];
$stripReps = $others ? max(1, (int) ceil(10 / count($others))) : 0;
$stripSet = [];
for ($r = 0; $r < $stripReps; $r++) {
    foreach ($others as $o) {
        $stripSet[] = $o;
    }
}
$stripSeconds = max(20, count($stripSet) * 4);
?>
<div class="ie-pdp<?= $others ? ' ie-pdp--with-strip' : '' ?>">
    <div class="ie-pdp__gallery">
        <figure class="is-product">
            <?= img_tag($main, '', '(min-width: 900px) 50vw, 100vw', false) ?>
        </figure>
        <?php foreach ($lifestyle as $pic): ?>
            <figure class="ie-pdp__extra"><?= img_tag($pic, '', '(min-width: 900px) 50vw, 100vw') ?></figure>
        <?php endforeach ?>
    </div>

    <div class="ie-pdp__panel">
        <div class="ie-pdp__inner">
            <?= component('components/flash', ['class' => 'ie-pdp__flash']) ?>
            <ol class="ie-crumbs" aria-label="Breadcrumb">
                <li><a href="<?= e(route('products.index')) ?>">Frames &amp; lenses</a></li>
                <li><a href="<?= e(route('products.index', ['category' => $category->slug])) ?>"><?= e($category->name) ?></a></li>
                <li aria-current="page"><?= e($product->name) ?></li>
            </ol>

            <div class="ie-pdp__title">
                <h1><?= e($product->name) ?></h1>
                <p class="ie-pdp__price">
                    <?php if ($product->price !== null): ?>
                        <?= e(App\Services\ShopService::money($product->price)) ?><?php if (! $canBuy): ?> <span class="ie-muted ie-small">(confirm in branch)</span><?php endif ?>
                    <?php else: ?>
                        <span class="ie-muted ie-small">Ask in branch</span>
                    <?php endif ?>
                </p>
            </div>
            <p class="ie-small ie-muted" style="margin-top:6px"><?= e(implode(' · ', array_filter([$category->name, $product->brand]))) ?></p>

            <div class="ie-pdp__row">
                <?php if ($status): ?>
                    <span class="ie-chip<?= $chip ?>"><?= icon($status->icon(), 'h-3.5 w-3.5') ?> <?= e($status->label()) ?></span>
                <?php endif ?>
                <?php if ($canBuy && $product->stock_quantity !== null && $product->stock_quantity <= 5): ?>
                    <span class="ie-small">Only <?= (int) $product->stock_quantity ?> left</span>
                <?php endif ?>
            </div>

            <?php if ($product->short_description): ?><p class="ie-pdp__desc"><?= e($product->short_description) ?></p><?php endif ?>

            <div class="ie-pdp__actions">
                <?php if ($showCart): ?>
                    <form method="POST" action="<?= e(route('shop.cart.add')) ?>" class="ie-pdp__buy">
                        <?= csrf_field() ?>
                        <input type="hidden" name="product_id" value="<?= (int) $product->id ?>">
                        <div class="ie-qty">
                            <label for="qty" class="ie-small">Quantity</label>
                            <select id="qty" name="quantity">
                                <?php for ($i = 1; $i <= $product->maxOrderQuantity(); $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor ?>
                            </select>
                            <button type="submit" class="ie-btn ie-btn--block"><?= icon('cart', 'h-4 w-4') ?> Add to cart</button>
                        </div>
                    </form>
                <?php else: ?>
                    <a href="<?= e(route('contact', ['product' => $product->slug])) ?>" class="ie-btn ie-btn--ghost ie-btn--block"><?= icon('mail', 'h-4 w-4') ?> Enquire About This Product</a>
                <?php endif ?>
                <a href="<?= e(route('appointments.create')) ?>" class="ie-link ie-pdp__book"><span>Book an eye test</span> <?= $arrow ?></a>
            </div>

            <div x-data="{ tab: 'details' }" class="ie-pdp__tabs">
                <div class="ie-tabs" role="tablist" aria-label="Product information">
                    <button type="button" role="tab" id="tab-details" aria-controls="panel-details" :aria-selected="(tab === 'details').toString()" aria-selected="true" @click="tab = 'details'">Details</button>
                    <button type="button" role="tab" id="tab-lenses" aria-controls="panel-lenses" :aria-selected="(tab === 'lenses').toString()" aria-selected="false" @click="tab = 'lenses'">Lenses &amp; prescription</button>
                    <button type="button" role="tab" id="tab-pickup" aria-controls="panel-pickup" :aria-selected="(tab === 'pickup').toString()" aria-selected="false" @click="tab = 'pickup'">Pickup &amp; delivery</button>
                </div>
                <div class="ie-tabpanel" role="tabpanel" id="panel-details" aria-labelledby="tab-details" x-show="tab === 'details'">
                    <?php if ($product->description): ?>
                        <div><?= nl2br(e($product->description)) ?></div>
                    <?php elseif ($product->short_description): ?>
                        <p><?= e($product->short_description) ?></p>
                    <?php endif ?>
                    <table class="ie-rows ie-rows--compact">
                        <?php if ($product->brand): ?><tr><th scope="row">Brand</th><td><?= e($product->brand) ?></td></tr><?php endif ?>
                        <tr><th scope="row">Category</th><td><?= e($category->name) ?></td></tr>
                        <?php if ($status): ?><tr><th scope="row">Availability</th><td><?= e($status->label()) ?></td></tr><?php endif ?>
                    </table>
                </div>
                <div class="ie-tabpanel" role="tabpanel" id="panel-lenses" aria-labelledby="tab-lenses" x-show="tab === 'lenses'" x-cloak>
                    <p>Prescription lenses and contact lenses need a valid prescription; our team will contact you to confirm it before your order is prepared.</p>
                    <?php if (! $isLens): ?><p style="margin-top:10px">Not sure of your prescription? <a href="<?= e(route('appointments.create')) ?>">Book an eye test</a>.</p><?php endif ?>
                </div>
                <div class="ie-tabpanel" role="tabpanel" id="panel-pickup" aria-labelledby="tab-pickup" x-show="tab === 'pickup'" x-cloak>
                    <?php if ($showCart): ?>
                        <p>Pay securely online by card or mobile money, then <?= $deliveryOn ? 'collect in branch or have it delivered' : 'collect in branch' ?>.</p>
                    <?php else: ?>
                        <p>Availability is not guaranteed and may vary by branch. We will confirm when we reply to your enquiry.</p>
                    <?php endif ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($others): ?>
    <section class="ie-strip" aria-labelledby="strip-heading" style="--ie-strip-dur: <?= (int) $stripSeconds ?>s">
        <div class="ie-strip__head">
            <h2 id="strip-heading" class="ie-eyebrow">More from our collection</h2>
            <a href="<?= e(route('products.index')) ?>" class="ie-strip__all">View all <?= $arrow ?></a>
        </div>
        <div class="ie-strip__viewport">
            <ul class="ie-strip__track">
                <?php foreach ([false, true] as $clone): ?>
                    <?php foreach ($stripSet as $k => $o): $pic = picture($o->image_path, '', 'frames', $o->id); $hidden = $clone || $k >= count($others); ?>
                        <li class="ie-strip__tile<?= $hidden ? ' is-clone' : '' ?>"<?= $hidden ? ' aria-hidden="true"' : '' ?>>
                            <a href="<?= e(route('products.show', $o->slug)) ?>" class="ie-strip__item"<?= $hidden ? ' tabindex="-1"' : '' ?>>
                                <span class="ie-strip__img"><?= img_tag(['url' => $pic['url'], 'alt' => '', 'srcset' => $pic['srcset']], '', '200px') ?></span>
                                <span class="ie-strip__name"><?= e($o->name) ?></span>
                                <span class="ie-strip__price"><?= $o->price !== null ? e(App\Services\ShopService::money($o->price)) : 'Ask in branch' ?></span>
                            </a>
                        </li>
                    <?php endforeach ?>
                <?php endforeach ?>
            </ul>
        </div>
    </section>
<?php endif ?>
