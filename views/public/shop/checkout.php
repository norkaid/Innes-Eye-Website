<?php
use App\Services\ShopService;

/** @var list<array{product: App\Models\Product, quantity: int, line_total: float}> $lines */
$this->layout('layouts/public', ['title' => 'Checkout', 'noindex' => true]);
$firstOption = array_key_first($options);
$chosen = old('fulfilment', $firstOption);
$branchOptions = [];
foreach ($branches as $b) {
    $branchOptions[$b->id] = $b->name;
}
?>
<section class="ie-pagehead ie-pagehead--compact">
    <div class="ie-container">
        <ol class="ie-crumbs"><li><a href="<?= e(route('home')) ?>">Home</a></li><li><a href="<?= e(route('shop.cart')) ?>">Cart</a></li><li aria-current="page">Checkout</li></ol>
        <p class="ie-eyebrow">Shop</p>
        <h1 class="ie-h1">Checkout</h1>
        <p class="ie-lead">Enter your details, choose pickup or delivery, then pay securely with Paystack.</p>
    </div>
</section>

<section class="ie-container ie-shop-page" x-data="{ fulfilment: <?= e(json_encode($chosen)) ?> }">
    <?= component('components/flash', ['class' => 'ie-flash']) ?>
    <?php if (! $options): ?>
        <?= component('components/alert', ['type' => 'warning', 'title' => 'Ordering is paused', 'slot' => 'Pickup and delivery are both switched off at the moment. Please contact us to order.']) ?>
    <?php else: ?>
        <form method="POST" action="<?= e(route('shop.checkout.store')) ?>" class="ie-split ie-checkout" novalidate data-once data-once-label="Opening payment page…">
            <?= csrf_field() ?>
            <?= component('components/form/honeypot') ?>
            <div class="ie-checkout__main">
                <fieldset class="ie-fieldset">
                    <legend><span class="ie-num">01</span> Your details</legend>
                    <div class="ie-form">
                        <?= component('components/form/input', ['name' => 'customer_name', 'label' => 'Full name', 'required' => true, 'attrs' => 'autocomplete="name"', 'value' => $prefill['customer_name'] ?? null]) ?>
                        <div class="ie-form-2">
                            <?= component('components/form/input', ['name' => 'customer_email', 'type' => 'email', 'label' => 'Email address', 'required' => true, 'attrs' => 'autocomplete="email"', 'value' => $prefill['customer_email'] ?? null, 'hint' => 'Your receipt and order updates are sent here.']) ?>
                            <?= component('components/form/input', ['name' => 'customer_phone', 'type' => 'tel', 'label' => 'Phone number', 'required' => true, 'attrs' => 'autocomplete="tel"', 'value' => $prefill['customer_phone'] ?? null]) ?>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="ie-fieldset">
                    <legend><span class="ie-num">02</span> Pickup or delivery</legend>
                    <div class="ie-radios">
                        <?php foreach ($options as $value => $label): ?>
                            <label class="ie-radio">
                                <input type="radio" name="fulfilment" value="<?= e($value) ?>" x-model="fulfilment" <?= $chosen === $value ? 'checked' : '' ?>>
                                <span><?= e($label) ?></span>
                            </label>
                        <?php endforeach ?>
                    </div>
                    <?php if ($msg = error('fulfilment')): ?><p class="form-error"><?= e($msg) ?></p><?php endif ?>
                    <div class="ie-form" style="margin-top:20px">
                        <div x-show="fulfilment === 'pickup'">
                            <?= component('components/form/select', ['name' => 'pickup_branch_id', 'label' => 'Collect from', 'required' => true, 'options' => $branchOptions, 'placeholder' => 'Choose a branch']) ?>
                        </div>
                        <div x-show="fulfilment === 'delivery'" x-cloak>
                            <?= component('components/form/textarea', ['name' => 'delivery_address', 'label' => 'Delivery address', 'required' => true, 'rows' => 3, 'hint' => 'House number, street, area, city and a landmark.']) ?>
                            <?php if ($site->get('shop_delivery_note')): ?><p class="form-hint"><?= e($site->get('shop_delivery_note')) ?></p><?php endif ?>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="ie-fieldset">
                    <legend><span class="ie-num">03</span> Anything else</legend>
                    <div class="ie-form">
                        <?= component('components/form/textarea', ['name' => 'customer_note', 'label' => 'Note for our team', 'rows' => 2, 'hint' => 'e.g. preferred pickup time. Please do not include medical details.']) ?>
                        <?= component('components/form/checkbox', ['name' => 'accept_terms', 'label' => 'I confirm my details are correct. Prescription items will be checked with me before they are prepared.']) ?>
                    </div>
                </fieldset>
            </div>

            <aside class="ie-summary ie-checkout__summary" aria-labelledby="order-heading">
                <h2 id="order-heading">Your order</h2>
                <ul class="ie-mini">
                    <?php foreach ($lines as $line): $p = $line['product']; $pic = picture($p->image_path, $p->name, 'frames', $p->id); ?>
                        <li>
                            <span class="ie-mini__img"><?= img_tag(['url' => $pic['url'], 'alt' => '', 'srcset' => $pic['srcset']], '', '64px') ?><span class="ie-mini__qty"><?= e($line['quantity']) ?></span></span>
                            <span class="ie-mini__name"><?= e($line['quantity']) ?> × <?= e($p->name) ?></span>
                            <span class="ie-mini__price"><?= e(ShopService::money($line['line_total'])) ?></span>
                        </li>
                    <?php endforeach ?>
                </ul>
                <table class="ie-rows ie-rows--compact">
                    <tr><th scope="row">Subtotal</th><td class="ie-right"><?= e(ShopService::money($subtotal)) ?></td></tr>
                    <tr x-show="fulfilment === 'delivery'" x-cloak><th scope="row">Delivery</th><td class="ie-right"><?= e(ShopService::money($deliveryFee)) ?></td></tr>
                    <tr class="ie-rows__total"><th scope="row">Total</th>
                        <td class="ie-right" x-text="fulfilment === 'delivery' ? <?= e(json_encode(ShopService::money($subtotal + $deliveryFee), JSON_UNESCAPED_UNICODE)) ?> : <?= e(json_encode(ShopService::money($subtotal), JSON_UNESCAPED_UNICODE)) ?>"><?= e(ShopService::money($subtotal)) ?></td>
                    </tr>
                </table>
                <button type="submit" class="ie-btn ie-btn--block ie-btn--square ie-btn--lg" style="margin-top:20px"><?= icon('card', 'h-4 w-4') ?> Pay with Paystack</button>
                <p class="ie-xs ie-muted" style="margin-top:12px">You will be taken to Paystack's secure page to pay by card or mobile money. We never see or store your card details.</p>
            </aside>
        </form>
    <?php endif ?>
</section>
