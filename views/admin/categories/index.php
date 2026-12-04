<?php $this->layout('layouts/admin', ['title' => 'Product categories']) ?>
<?php $this->start('actions') ?><a href="<?= e(route('admin.categories.create')) ?>" class="btn-primary"><?= icon('plus', 'h-4 w-4') ?> New category</a><?php $this->stop() ?>
<?php if ($categories === []): ?>
    <?= component('components/empty-state', ['title' => 'No categories', 'icon' => 'tag']) ?>
<?php else: ?>
    <div class="card overflow-x-auto">
        <table class="table-admin">
            <thead><tr><th scope="col">Order</th><th scope="col">Name</th><th scope="col">Products</th><th scope="col">Visible</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody class="divide-y divide-navy/10 bg-white">
                <?php foreach ($categories as $c): ?>
                    <tr>
                        <td><?= e($c->display_order) ?></td>
                        <td class="font-semibold text-navy"><?= e($c->name) ?></td>
                        <td><?= e($counts[$c->id] ?? 0) ?></td>
                        <td><?= $c->is_active ? 'Yes' : 'No (hidden)' ?></td>
                        <td class="whitespace-nowrap text-right">
                            <a href="<?= e(route('admin.categories.edit', $c->id)) ?>" class="btn-secondary btn-sm">Edit</a>
                            <?= component('components/admin/delete-button', ['action' => route('admin.categories.destroy', $c->id), 'confirm' => 'Delete this category?']) ?>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
<?php endif ?>
