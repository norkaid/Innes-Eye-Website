<?php
use App\Models\Appointment;
use App\Models\Order;
use App\Services\ShopService;

/** @var App\Core\Paginator $payments */
$this->layout('layouts/admin', ['title' => 'Payments']);
$router = App\Core\App::router();
ob_start();
?>
<div class="lg:col-span-2"><label for="q" class="form-label">Search</label><input id="q" name="q" type="search" value="<?= e($filters['q'] ?? '') ?>" placeholder="Payment reference or email" class="form-input"></div>
<?= component('components/form/select', ['name' => 'status', 'label' => 'Result', 'options' => ['success' => 'Successful', 'pending' => 'Started', 'failed' => 'Failed', 'abandoned' => 'Not completed'], 'value' => $filters['status'] ?? '', 'placeholder' => 'Any']) ?>
<?= component('components/form/select', ['name' => 'type', 'label' => 'For', 'options' => ['order' => 'Shop orders', 'appointment' => 'Appointment fees'], 'value' => $filters['type'] ?? '', 'placeholder' => 'Everything']) ?>
<?= component('components/form/input', ['name' => 'from', 'type' => 'date', 'label' => 'From', 'value' => $filters['from'] ?? '']) ?>
<?= component('components/form/input', ['name' => 'to', 'type' => 'date', 'label' => 'To', 'value' => $filters['to'] ?? '']) ?>
<?php $filterFields = ob_get_clean(); ?>
<?php if (! $configured): ?>
    <?= component('components/alert', ['type' => 'warning', 'title' => 'Paystack is not set up', 'class' => 'mb-6', 'slot' => 'Add <code>PAYSTACK_SECRET_KEY</code> (and <code>PAYSTACK_PUBLIC_KEY</code>) to the <code>.env</code> file. Until then the shop and booking-fee payments are hidden from customers.']) ?>
<?php elseif ($testMode): ?>
    <?= component('components/alert', ['type' => 'info', 'title' => 'Test mode', 'class' => 'mb-6', 'slot' => 'Paystack test keys are in use: no real money is taken. Switch to live keys (<code>sk_live_…</code>) before going live.']) ?>
<?php endif ?>
<?= component('components/admin/filter-bar', ['action' => route('admin.payments.index'), 'slot' => $filterFields]) ?>
<p class="mb-4 text-sm">Received in the selected period: <strong class="text-navy"><?= e(ShopService::money($received)) ?></strong> (successful payments only; refunds are made and shown in the Paystack dashboard).</p>
<?php if ($payments->isEmpty()): ?>
    <?= component('components/empty-state', ['title' => 'No payments yet', 'icon' => 'card']) ?>
<?php else: ?>
    <div class="card overflow-x-auto">
        <table class="table-admin">
            <caption class="sr-only">Payments</caption>
            <thead><tr><th scope="col">Reference</th><th scope="col">For</th><th scope="col">Amount</th><th scope="col">Result</th><th scope="col">Method</th><th scope="col">Date</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody class="divide-y divide-navy/10 bg-white">
                <?php foreach ($payments as $p): $payable = $p->payable; ?>
                    <tr>
                        <td class="font-mono text-xs"><?= e($p->reference) ?><span class="block font-sans"><?= e($p->customer_email) ?></span></td>
                        <td>
                            <?php if ($payable instanceof Order): ?>
                                <?php if (can('orders.view')): ?><a href="<?= e(route('admin.orders.show', $payable->reference)) ?>">Order <?= e($payable->reference) ?></a><?php else: ?>Order <?= e($payable->reference) ?><?php endif ?>
                            <?php elseif ($payable instanceof Appointment): ?>
                                <?php if (can('appointments.view') && $router->has('admin.appointments.show')): ?><a href="<?= e(route('admin.appointments.show', $payable->reference_code)) ?>">Appointment <?= e($payable->reference_code) ?></a><?php else: ?>Appointment <?= e($payable->reference_code) ?><?php endif ?>
                            <?php else: ?>—<?php endif ?>
                        </td>
                        <td class="whitespace-nowrap"><?= e(ShopService::money($p->amount())) ?></td>
                        <td><?= e($p->statusLabel()) ?><?php if ($p->gateway_response && $p->status !== 'success'): ?><span class="block text-xs"><?= e($p->gateway_response) ?></span><?php endif ?></td>
                        <td><?= e($p->channelLabel() ?? '—') ?></td>
                        <td class="whitespace-nowrap"><?= e($p->created_at->format('j M Y, H:i')) ?></td>
                        <td class="text-right">
                            <?php if ($p->status === 'pending' && $configured): ?>
                                <?= component('components/admin/delete-button', ['action' => route('admin.payments.recheck', $p->id), 'method' => 'POST', 'label' => 'Check again', 'confirm' => 'Ask Paystack for the latest result of this payment?', 'class' => 'btn-secondary btn-sm']) ?>
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?= $payments->links() ?>
<?php endif ?>
