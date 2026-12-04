<?php $this->layout('layouts/admin', ['title' => 'Edit '.$customer->name]) ?>
<?php $this->start('breadcrumb') ?><a href="<?= e(route('admin.customers.index')) ?>">Customers</a> / <a href="<?= e(route('admin.customers.show', $customer->id)) ?>"><?= e($customer->name) ?></a><?php $this->stop() ?>
<form method="POST" action="<?= e(route('admin.customers.update', $customer->id)) ?>" class="card max-w-2xl space-y-5 p-6" novalidate>
    <?= csrf_field() ?><?= method_field('PATCH') ?>
    <div class="grid gap-5 sm:grid-cols-2">
        <?= component('components/form/input', ['name' => 'first_name', 'label' => 'First name', 'required' => true, 'value' => $customer->first_name]) ?>
        <?= component('components/form/input', ['name' => 'last_name', 'label' => 'Last name', 'required' => true, 'value' => $customer->last_name]) ?>
    </div>
    <?= component('components/form/input', ['name' => 'email', 'type' => 'email', 'label' => 'Email', 'required' => true, 'value' => $customer->email]) ?>
    <?= component('components/form/input', ['name' => 'phone', 'type' => 'tel', 'label' => 'Phone', 'value' => $customer->phone]) ?>
    <div class="flex gap-3"><button class="btn-primary" type="submit">Save</button><a href="<?= e(route('admin.customers.show', $customer->id)) ?>" class="btn-secondary">Cancel</a></div>
</form>
