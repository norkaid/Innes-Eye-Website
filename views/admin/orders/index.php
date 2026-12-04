<?php
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Services\ShopService;

/** @var App\Core\Paginator $orders */
$this->layout('layouts/admin', ['title' => 'Orders']);
ob_start();
?>
<div class="lg:col-span-2"><label for="q" class="form-label">Search</label><input id="q" name="q" type="search" value="<?= e($filters['q'] ?? '') ?>" placeholder="Reference, name, email or phone" class="form-input"></div>
<?= component('components/form/select', ['name' => 'status', 'label' => 'Order status', 'options' => OrderStatus::options(), 'value' => $filters['status'] ?? '', 'placeholder' => 'Any status']) ?>
<?= component('components/form/select', ['name' => 'payment', 'label' => 'Payment', 'options' => PaymentStatus::options(), 'value' => $filters['payment'] ?? '', 'placeholder' => 'Any']) ?>
<?php $filterFields = ob_get_clean(); ?>
<?= component('components/admin/filter-bar', ['action' => route('admin.orders.index'), 'slot' => $filterFields]) ?>
<?php if ($orders->isEmpty()): ?>
    <?= component('components/empty-state', ['title' => 'No orders match', 'icon' => 'cart']) ?>
<?php else: ?>
    <div class="card overflow-x-auto">
        <table class="table-admin">
            <caption class="sr-only">Orders</caption>
            <thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Items</th><th scope="col">Total</th><th scope="col">Collection</th><th scope="col">Status</th></tr></thead>
            <tbody class="divide-y divide-navy/10 bg-white">
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><a href="<?= e(route('admin.orders.show', $o->reference)) ?>" class="font-semibold"><?= e($o->reference) ?></a><span class="block text-xs"><?= e($o->created_at->format('j M Y, H:i')) ?></span></td>
                        <td><?= e($o->customer_name) ?><span class="block text-xs"><?= e($o->customer_phone) ?></span></td>
                        <td class="max-w-xs text-sm"><?= e($o->shortSummary()) ?></td>
                        <td class="whitespace-nowrap"><?= e(ShopService::money($o->total)) ?></td>
                        <td class="text-sm"><?= e($o->fulfilmentLabel()) ?></td>
                        <td><div class="flex flex-col items-start gap-1"><?= component('components/status-badge', ['status' => $o->status, 'size' => 'sm']) ?><?= component('components/status-badge', ['status' => $o->payment_status, 'size' => 'sm']) ?><?php if ($o->stock_issue): ?><span class="text-xs font-semibold text-red-700">Stock issue</span><?php endif ?></div></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?= $orders->links() ?>
<?php endif ?>
