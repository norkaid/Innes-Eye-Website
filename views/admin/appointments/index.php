<?php
use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;

$this->layout('layouts/admin', ['title' => 'Appointment requests']);
ob_start();
?>
    <div class="lg:col-span-2"><label for="q" class="form-label">Search</label><input id="q" name="q" type="search" value="<?= e($filters['q'] ?? '') ?>" placeholder="Reference, name, email or phone" class="form-input"></div>
    <?= component('components/form/select', ['name' => 'status', 'label' => 'Status', 'options' => AppointmentStatus::options(), 'value' => $filters['status'] ?? '', 'placeholder' => 'Any status']) ?>
    <?= component('components/form/select', ['name' => 'payment', 'label' => 'Deposit', 'options' => PaymentStatus::options(), 'value' => $filters['payment'] ?? '', 'placeholder' => 'Any']) ?>
    <?= component('components/form/select', ['name' => 'branch', 'label' => 'Branch', 'options' => $branches, 'value' => $filters['branch'] ?? '', 'placeholder' => 'Any branch']) ?>
    <?= component('components/form/select', ['name' => 'service', 'label' => 'Service', 'options' => $services, 'value' => $filters['service'] ?? '', 'placeholder' => 'Any service']) ?>
    <div class="grid grid-cols-2 gap-2 lg:col-span-1">
        <div><label for="from" class="form-label">From</label><input id="from" type="date" name="from" value="<?= e($filters['from'] ?? '') ?>" class="form-input px-2"></div>
        <div><label for="to" class="form-label">To</label><input id="to" type="date" name="to" value="<?= e($filters['to'] ?? '') ?>" class="form-input px-2"></div>
    </div>
<?php $fields = ob_get_clean() ?>
<?= component('components/admin/filter-bar', ['action' => route('admin.appointments.index'), 'slot' => $fields]) ?>

<?php if ($appointments->isEmpty()): ?>
    <?= component('components/empty-state', ['title' => 'No appointment requests match', 'icon' => 'calendar']) ?>
<?php else: ?>
    <div class="card overflow-x-auto">
        <table class="table-admin">
            <caption class="sr-only">Appointment requests</caption>
            <thead><tr><th scope="col">Reference</th><th scope="col">Customer</th><th scope="col">Service &amp; branch</th><th scope="col">Requested</th><th scope="col">Confirmed</th><th scope="col">Status</th></tr></thead>
            <tbody class="divide-y divide-navy/10 bg-white">
                <?php foreach ($appointments as $a): ?>
                    <tr>
                        <td><a href="<?= e(route('admin.appointments.show', $a->reference_code)) ?>" class="font-mono font-semibold"><?= e($a->reference_code) ?></a><span class="block text-xs"><?= e($a->created_at?->format('j M, H:i')) ?></span></td>
                        <td><span class="font-semibold text-navy"><?= e($a->customer_name) ?></span><span class="block text-xs"><?= e($a->customer_phone) ?></span></td>
                        <td><?= e($a->service?->name) ?><span class="block text-xs"><?= e($a->branch?->name) ?></span></td>
                        <td><?= e($a->requestedStart()->format('D j M Y, H:i')) ?></td>
                        <td><?= e($a->confirmed_start_at?->format('D j M, H:i') ?? '—') ?></td>
                        <td><div class="flex flex-col items-start gap-1"><?= component('components/status-badge', ['status' => $a->status, 'size' => 'sm']) ?><?php if ($a->payment_status !== PaymentStatus::NotRequired): ?><span class="text-xs">Deposit:</span> <?= component('components/status-badge', ['status' => $a->payment_status, 'size' => 'sm']) ?><?php endif ?></div></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?= $appointments->links() ?>
<?php endif ?>
