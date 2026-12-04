<?php
$this->layout('layouts/admin', ['title' => $customer->name]);
$hasRoute = fn (string $name) => App\Core\App::router()->has($name);
?>
<?php $this->start('breadcrumb') ?><a href="<?= e(route('admin.customers.index')) ?>">Customers</a><?php $this->stop() ?>
<?php $this->start('actions') ?>
    <?php if (can('customers.manage')): ?>
        <a href="<?= e(route('admin.customers.edit', $customer->id)) ?>" class="btn-secondary btn-sm">Edit details</a>
        <?= component('components/admin/delete-button', [
            'action' => route('admin.customers.toggle', $customer->id),
            'method' => 'PATCH',
            'label' => $customer->is_active ? 'Deactivate account' : 'Reactivate account',
            'confirm' => $customer->is_active ? 'Deactivate this account? The customer will be signed out and unable to sign in.' : 'Reactivate this account?',
            'class' => $customer->is_active ? 'btn-danger btn-sm' : 'btn-primary btn-sm',
        ]) ?>
    <?php endif ?>
<?php $this->stop() ?>
<section class="card p-6">
    <dl class="grid gap-4 text-sm sm:grid-cols-4">
        <div><dt class="font-semibold text-navy">Email</dt><dd><?= e($customer->email) ?></dd></div>
        <div><dt class="font-semibold text-navy">Phone</dt><dd><?= e($customer->phone ?: '—') ?></dd></div>
        <div><dt class="font-semibold text-navy">Account</dt><dd><?= $customer->is_active ? 'Active' : 'Deactivated' ?></dd></div>
        <div><dt class="font-semibold text-navy">Last sign-in</dt><dd><?= e($customer->last_login_at?->format('j M Y, H:i') ?? '—') ?></dd></div>
    </dl>
</section>
<section class="card mt-6 overflow-x-auto" aria-labelledby="ah">
    <h2 id="ah" class="p-6 pb-0 text-lg font-semibold">Appointment history</h2>
    <?php if ($appointments === []): ?>
        <p class="p-6 text-sm">No appointment requests.</p>
    <?php else: ?>
        <table class="table-admin mt-4">
            <thead><tr><th scope="col">Reference</th><th scope="col">Service</th><th scope="col">Branch</th><th scope="col">Requested</th><th scope="col">Status</th></tr></thead>
            <tbody class="divide-y divide-navy/10">
                <?php foreach ($appointments as $a): ?>
                    <tr>
                        <td><?php if (can('appointments.view') && $hasRoute('admin.appointments.show')): ?><a href="<?= e(route('admin.appointments.show', $a->reference_code)) ?>" class="font-mono"><?= e($a->reference_code) ?></a><?php else: ?><span class="font-mono"><?= e($a->reference_code) ?></span><?php endif ?></td>
                        <td><?= e($a->service?->name) ?></td><td><?= e($a->branch?->name) ?></td>
                        <td><?= e($a->requestedStart()->format('j M Y, H:i')) ?></td>
                        <td><?= component('components/status-badge', ['status' => $a->status, 'size' => 'sm']) ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    <?php endif ?>
</section>
<?php if ($enquiries !== []): ?>
    <section class="card mt-6 p-6" aria-labelledby="eh">
        <h2 id="eh" class="text-lg font-semibold">Enquiries</h2>
        <ul class="mt-3 divide-y divide-navy/10">
            <?php foreach ($enquiries as $en): ?>
                <li class="flex justify-between py-2 text-sm"><a href="<?= e($hasRoute('admin.enquiries.show') ? route('admin.enquiries.show', $en->id) : '#') ?>"><?= e($en->subject) ?></a><?= component('components/status-badge', ['status' => $en->status, 'size' => 'sm']) ?></li>
            <?php endforeach ?>
        </ul>
    </section>
<?php endif ?>
