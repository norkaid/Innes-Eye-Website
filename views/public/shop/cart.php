<?php
use App\Services\ShopService;

/** @var list<array{product: App\Models\Product, quantity: int, line_total: float}> $lines @var float $subtotal */
$this->layout('layouts/public', ['title' => 'Your cart', 'noindex' => true]);
$arrow = '<svg class="ie-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
$itemCount = array_sum(array_map(fn ($l) => (int) $l['quantity'], $lines));
?>
<section class="ie-pagehead ie-pagehead--compact">
    <div class="ie-container">
        <ol class="ie-crumbs"><li><a href="<?= e(route('home')) ?>">Home</a></li><li><a href="<?= e(route('products.index')) ?>">Frames &amp; lenses</a></li><li aria-current="page">Cart</li></ol>
        <p class="ie-eyebrow">Shop</p>
        <h1 class="ie-h1">Your cart</h1>
        <?php if ($lines !== []): ?><p class="ie-lead"><?= (int) $itemCount ?> <?= $itemCount === 1 ? 'item' : 'items' ?> · <?= e(ShopService::money($subtotal)) ?></p><?php endif ?>
    </div>
</section>

<section class="ie-container ie-shop-page">
    <?= component('components/flash', ['class' => 'ie-flash']) ?>
    <?php if ($lines === []): ?>
        <div class="ie-empty">
            <?= icon('cart', 'ie-empty__icon') ?>
            <h2 class="ie-h3">Your cart is empty</h2>
            <p class="ie-muted">Browse our <a href="<?= e(route('products.index')) ?>" class="ie-underline">frames and lenses</a> and choose products marked “Buy online”.</p>
            <a href="<?= e(route('products.index')) ?>" class="ie-btn">Shop frames <?= $arrow ?></a>
        </div>
    <?php else: ?>
        <div class="ie-cart">
            <form method="POST" action="<?= e(route('shop.cart.update')) ?>" id="cart-form" class="ie-cart__lines">
                <?= csrf_field() ?><?= method_field('PATCH') ?>
                <h2 class="ie-sr">Items in your cart</h2>
                <ul class="ie-lines">
                    <?php foreach ($lines as $line): $p = $line['product']; $pic = picture($p->image_path, $p->name, 'frames', $p->id); ?>
                        <li class="ie-line">
                            <a href="<?= e(route('products.show', $p->slug)) ?>" class="ie-line__img" tabindex="-1" aria-hidden="true"><?= img_tag(['url' => $pic['url'], 'alt' => '', 'srcset' => $pic['srcset']], '', '160px') ?></a>
                            <div class="ie-line__body">
                                <div class="ie-line__top">
                                    <div>
                                        <h3 class="ie-line__name"><a href="<?= e(route('products.show', $p->slug)) ?>"><?= e($p->name) ?></a></h3>
                                        <p class="ie-small ie-muted"><?= e(implode(' · ', array_filter([$p->brand, ShopService::money($p->price).' each']))) ?></p>
                                    </div>
                                    <p class="ie-line__total"><?= e(ShopService::money($line['line_total'])) ?></p>
                                </div>
                                <div class="ie-line__ctrl">
                                    <label for="q-<?= e($p->id) ?>" class="ie-small">Qty <span class="ie-sr">of <?= e($p->name) ?></span></label>
                                    <select id="q-<?= e($p->id) ?>" name="quantities[<?= e($p->id) ?>]" class="ie-select" onchange="this.form.submit()">
                                        <?php for ($i = 0; $i <= $p->maxOrderQuantity(); $i++): ?><option value="<?= $i ?>" <?= $i === $line['quantity'] ? 'selected' : '' ?>><?= $i === 0 ? 'Remove' : $i ?></option><?php endfor ?>
                                    </select>
                                    <button type="submit" form="remove-<?= e($p->id) ?>" class="ie-textbtn">Remove<span class="ie-sr"> <?= e($p->name) ?></span></button>
                                </div>
                            </div>
                        </li>
                    <?php endforeach ?>
                </ul>
                <noscript><p style="margin-top:16px"><button class="ie-btn ie-btn--ghost ie-btn--sm" type="submit">Update quantities</button></p></noscript>
            </form>
            <?php foreach ($lines as $line): ?>
                <form id="remove-<?= e($line['product']->id) ?>" method="POST" action="<?= e(route('shop.cart.remove', $line['product']->id)) ?>" hidden><?= csrf_field() ?><?= method_field('DELETE') ?></form>
            <?php endforeach ?>

            <aside class="ie-summary ie-cart__summary" aria-labelledby="summary-heading">
                <h2 id="summary-heading">Summary</h2>
                <table class="ie-rows ie-rows--compact">
                    <tr><th scope="row">Subtotal</th><td class="ie-right"><?= e(ShopService::money($subtotal)) ?></td></tr>
                    <tr><th scope="row">Pickup or delivery</th><td class="ie-right ie-muted">At checkout</td></tr>
                </table>
                <p class="ie-small ie-muted" style="margin-top:14px">Delivery or pickup is chosen at checkout.</p>
                <div class="ie-stack" style="--ie-stack:10px;margin-top:20px">
                    <a href="<?= e(route('shop.checkout')) ?>" class="ie-btn ie-btn--block ie-btn--square">Go to checkout <?= $arrow ?></a>
                    <a href="<?= e(route('products.index')) ?>" class="ie-btn ie-btn--ghost ie-btn--block ie-btn--square">Continue shopping</a>
                </div>
            </aside>
        </div>
    <?php endif ?>
</section>
