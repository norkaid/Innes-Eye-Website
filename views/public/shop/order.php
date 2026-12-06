<?php
use App\Enums\PaymentStatus;
use App\Services\ShopService;

/** @var App\Models\Order $order */
$this->layout('layouts/public', ['title' => 'Order '.$order->reference, 'noindex' => true, 'pad' => true]);
$chip = function ($status): string {
    $tone = ['teal' => ' ie-chip--ok', 'amber' => ' ie-chip--warn'][$status->tone()] ?? '';

    return '<span class="ie-chip'.$tone.'">'.icon($status->icon(), 'h-3.5 w-3.5').' '.e($status->label()).'</span>';
};
?>
<section class="ie-container ie-receipt-wrap">
    <?= component('components/flash', ['class' => 'ie-flash']) ?>
    <article class="ie-receipt">
        <header class="ie-receipt__head">
            <p class="ie-eyebrow">Order</p>
            <h1 class="ie-receipt__ref"><?= e($order->reference) ?></h1>
            <div class="ie-row" style="margin-top:16px;gap:8px"><?= $chip($order->status) ?><?= $chip($order->payment_status) ?></div>
        </header>

        <?php if ($order->isAwaitingPayment()): ?>
            <div class="ie-note ie-receipt__block">
                <h2 class="ie-h4">Payment needed: <?= e(ShopService::money($order->total)) ?></h2>
                <p style="margin-top:6px">Your order is saved but not paid yet. It will be prepared once payment is received.</p>
                <form method="POST" action="<?= e(signed_route('shop.orders.pay', $order->reference)) ?>" style="margin-top:16px" data-once data-once-label="Opening payment page…"><?= csrf_field() ?><button class="ie-btn ie-btn--square" type="submit"><?= icon('card', 'h-4 w-4') ?> Pay with Paystack</button></form>
            </div>
        <?php elseif ($order->payment_status === PaymentStatus::Paid): ?>
            <div class="ie-note ie-note--accent ie-receipt__block" role="status">
                <h2 class="ie-h4">Payment received</h2>
                <p style="margin-top:6px">Thank you! We received <?= e(ShopService::money($order->total)) ?> on <?= e($order->paid_at?->format('j M Y, H:i')) ?>.
                    <?= e($order->fulfilment === 'delivery' ? 'We will contact you to arrange delivery.' : 'We will let you know when your order is ready to collect.') ?></p>
            </div>
        <?php endif ?>

        <table class="ie-rows ie-receipt__items">
            <caption class="ie-sr">Items</caption>
            <thead><tr><th scope="col">Item</th><th scope="col" class="ie-right">Qty</th><th scope="col" class="ie-right">Total</th></tr></thead>
            <tbody>
                <?php foreach ($order->items as $item): ?>
                    <tr><td><?= e($item->product_name) ?></td><td class="ie-right"><?= e($item->quantity) ?></td><td class="ie-right"><?= e(ShopService::money($item->line_total)) ?></td></tr>
                <?php endforeach ?>
                <?php if ((float) $order->delivery_fee > 0): ?><tr><td>Delivery</td><td></td><td class="ie-right"><?= e(ShopService::money($order->delivery_fee)) ?></td></tr><?php endif ?>
            </tbody>
            <tfoot>
                <tr class="ie-rows__total"><th scope="row">Total</th><td></td><td class="ie-right"><?= e(ShopService::money($order->total)) ?></td></tr>
            </tfoot>
        </table>

        <dl class="ie-facts">
            <div><dt>Collection</dt><dd><?= e($order->fulfilmentLabel()) ?></dd></div>
            <div><dt>Placed</dt><dd><?= e($order->created_at->format('j M Y, H:i')) ?></dd></div>
        </dl>
        <p class="ie-small ie-muted ie-receipt__foot">Questions about your order? <a href="<?= e(route('contact')) ?>" class="ie-underline">Contact us</a> and quote <strong><?= e($order->reference) ?></strong>.</p>
    </article>
</section>
