<?php $this->layout('layouts/admin', ['title' => 'Customers']) ?>
<form method="GET" action="<?= e(route('admin.customers.index')) ?>" role="search" class="card mb-6 flex flex-wrap items-end gap-3 p-4">
    <div class="min-w-64 flex-1"><label for="q" class="form-label">Search customers</label><input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Name, email or phone" class="form-input"></div>
    <button class="btn-primary" type="submit">Search</button>
</form>
<p class="mb-4 text-sm">Registered customer accounts. Guest appointment requests are listed under Appointments.</p>
<?php if ($customers->isEmpty()): ?>
    <?= component('components/empty-state', ['title' => 'No customer accounts found', 'icon' => 'users']) ?>
<?php else: ?>
    <div class="card overflow-x-auto">
        <table class="table-admin">
            <caption class="sr-only">Customer accounts</caption>
            <thead><tr><th scope="col">Name</th><th scope="col">Contact</th><th scope="col">Requests</th><th scope="col">Joined</th><th scope="col">Account</th></tr></thead>
            <tbody class="divide-y divide-navy/10 bg-white">
                <?php foreach ($customers as $c): ?>
                    <tr>
                        <td><a href="<?= e(route('admin.customers.show', $c->id)) ?>" class="font-semibold"><?= e($c->name) ?></a></td>
                        <td><?= e($c->email) ?><span class="block text-xs"><?= e($c->phone) ?></span></td>
                        <td><?= e($c->appointments_count) ?></td>
                        <td><?= e($c->created_at?->format('j M Y')) ?></td>
                        <td><?= $c->is_active ? 'Active' : 'Deactivated' ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?= $customers->links() ?>
<?php endif ?>
