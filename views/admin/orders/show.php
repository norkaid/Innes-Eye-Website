<?php
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Services\ShopService;

/** @var App\Models\Order $order */
$this->layout('layouts/admin', ['title' => 'Order '.$order->reference]);
?>
<?php $this->start('breadcrumb') ?><a href="<?= e(route('admin.orders.index')) ?>">Orders</a><?php $this->stop() ?>
<div class="grid gap-6 xl:grid-cols-3">
    <div class="space-y-6 xl:col-span-2">
        <div class="card p-6">
            <div class="flex flex-wrap items-center gap-2"><?= component('components/status-badge', ['status' => $order->status]) ?><?= component('components/status-badge', ['status' => $order->payment_status]) ?></div>
            <?php if ($order->stock_issue): ?>
                <?= component('components/alert', ['type' => 'error', 'title' => 'Stock issue', 'class' => 'mt-4', 'slot' => 'When this order was paid, there was less stock than ordered. Check availability and contact the customer.']) ?>
            <?php endif ?>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="font-semibold text-navy">Customer</dt><dd><?= e($order->customer_name) ?><?php if ($order->user): ?> <span class="text-xs">(registered account)</span><?php endif ?></dd></div>
                <div><dt class="font-semibold text-navy">Contact</dt><dd><a href="mailto:<?= e($order->customer_email) ?>"><?= e($order->customer_email) ?></a><br><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $order->customer_phone)) ?>"><?= e($order->customer_phone) ?></a></dd></div>
                <div><dt class="font-semibold text-navy">Collection</dt><dd><?= e($order->fulfilmentLabel()) ?></dd></div>
                <?php if ($order->delivery_address): ?><div><dt class="font-semibold text-navy">Delivery address</dt><dd class="whitespace-pre-line"><?= e($order->delivery_address) ?></dd></div><?php endif ?>
                <div><dt class="font-semibold text-navy">Placed</dt><dd><?= e($order->created_at->format('j M Y, H:i')) ?></dd></div>
                <div><dt class="font-semibold text-navy">Paid</dt><dd><?= e($order->paid_at?->format('j M Y, H:i') ?? '—') ?></dd></div>
                <?php if ($order->customer_note): ?><div class="sm:col-span-2"><dt class="font-semibold text-navy">Customer note</dt><dd class="whitespace-pre-line"><?= e($order->customer_note) ?></dd></div><?php endif ?>
            </dl>
        </div>
        <div class="card overflow-x-auto">
            <table class="table-admin">
                <caption class="px-4 pt-4 text-left font-semibold text-navy">Items</caption>
                <thead><tr><th scope="col">Product</th><th scope="col">Unit price</th><th scope="col">Qty</th><th scope="col" class="text-right">Total</th></tr></thead>
                <tbody class="divide-y divide-navy/10 bg-white">
                    <?php foreach ($order->items as $item): ?>
                        <tr>
                            <td><?php if ($item->product && App\Core\App::router()->has('admin.products.edit')): ?><a href="<?= e(route('admin.products.edit', $item->product->id)) ?>"><?= e($item->product_name) ?></a><?php else: ?><?= e($item->product_name) ?><?php endif ?></td>
                            <td><?= e(ShopService::money($item->unit_price)) ?></td>
                            <td><?= e($item->quantity) ?></td>
                            <td class="text-right"><?= e(ShopService::money($item->line_total)) ?></td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ((float) $order->delivery_fee > 0): ?><tr><td colspan="3">Delivery</td><td class="text-right"><?= e(ShopService::money($order->delivery_fee)) ?></td></tr><?php endif ?>
                    <tr><th scope="row" colspan="3" class="text-left">Total</th><td class="text-right font-bold text-navy"><?= e(ShopService::money($order->total)) ?></td></tr>
                </tbody>
            </table>
        </div>
        <div class="card overflow-x-auto">
            <table class="table-admin">
                <caption class="px-4 pt-4 text-left font-semibold text-navy">Payment attempts</caption>
                <thead><tr><th scope="col">Reference</th><th scope="col">Amount</th><th scope="col">Result</th><th scope="col">Method</th><th scope="col">Date</th></tr></thead>
                <tbody class="divide-y divide-navy/10 bg-white">
                    <?php $payments = $order->payments; ?>
                    <?php foreach ($payments as $p): ?>
                        <tr><td class="font-mono text-xs"><?= e($p->reference) ?></td><td><?= e(ShopService::money($p->amount())) ?></td><td><?= e($p->statusLabel()) ?></td><td><?= e($p->channelLabel() ?? '—') ?></td><td><?= e($p->created_at->format('j M Y, H:i')) ?></td></tr>
                    <?php endforeach ?>
                    <?php if ($payments === []): ?>
                        <tr><td colspan="5">No payment attempts yet.</td></tr>
                    <?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="space-y-6">
        <?php if (can('orders.manage')): ?>
            <?php $next = $order->status->staffTransitions((string) $order->fulfilment); ?>
            <?php if ($next): ?>
                <?php $nextOptions = [];
                foreach ($next as $s) {
                    $nextOptions[$s->value] = $s->label();
                } ?>
                <form method="POST" action="<?= e(route('admin.orders.update', $order->reference)) ?>" class="card space-y-4 p-6">
                    <?= csrf_field() ?><?= method_field('PATCH') ?>
                    <h2 class="font-semibold">Update order</h2>
                    <?= component('components/form/select', ['name' => 'status', 'label' => 'New status', 'required' => true, 'options' => $nextOptions]) ?>
                    <?= component('components/form/checkbox', ['name' => 'notify', 'label' => 'Notify the customer (email, SMS and their account)', 'checked' => true]) ?>
                    <?php if ($order->payment_status === PaymentStatus::Paid): ?><p class="text-xs">Cancelling a paid order returns its items to stock. Refund the customer in the Paystack dashboard.</p><?php endif ?>
                    <button class="btn-primary" type="submit">Save</button>
                </form>
            <?php endif ?>
            <form method="POST" action="<?= e(route('admin.orders.note', $order->reference)) ?>" class="card space-y-4 p-6">
                <?= csrf_field() ?><?= method_field('PATCH') ?>
                <?= component('components/form/textarea', ['name' => 'staff_note', 'label' => 'Internal note (staff only)', 'rows' => 4, 'value' => $order->staff_note]) ?>
                <button class="btn-secondary" type="submit">Save note</button>
            </form>
            <?php if ($order->payment_status === PaymentStatus::Paid && $order->status === OrderStatus::Cancelled): ?>
                <div class="card space-y-3 p-6">
                    <h2 class="font-semibold">Refund</h2>
                    <p class="text-sm">Refund <?= e(ShopService::money($order->total)) ?> in the Paystack dashboard (Transactions → this payment → Refund), then record it here.</p>
                    <?= component('components/admin/delete-button', ['action' => route('admin.orders.refund', $order->reference), 'method' => 'POST', 'label' => 'Record refund', 'confirm' => 'Have you refunded this payment in Paystack?', 'class' => 'btn-secondary']) ?>
                </div>
            <?php endif ?>
        <?php endif ?>
        <?php if ($order->handler): ?><p class="text-sm">Last updated by <?= e($order->handler->name) ?>.</p><?php endif ?>
    </div>
</div>
