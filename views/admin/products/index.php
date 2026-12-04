<?php $this->layout('layouts/admin', ['title' => 'Products']) ?>
<?php $this->start('actions') ?><a href="<?= e(route('admin.products.create')) ?>" class="btn-primary"><?= icon('plus', 'h-4 w-4') ?> New product</a><?php $this->stop() ?>
<form method="GET" action="<?= e(route('admin.products.index')) ?>" role="search" class="card mb-4 flex flex-wrap items-end gap-3 p-4">
    <?php if ($archived): ?><input type="hidden" name="archived" value="1"><?php endif ?>
    <div class="min-w-56 flex-1"><label for="q" class="form-label">Search</label><input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Name or brand" class="form-input"></div>
    <?= component('components/form/select', ['name' => 'category', 'label' => 'Category', 'options' => $categories, 'value' => $category, 'placeholder' => 'All categories']) ?>
    <button class="btn-primary" type="submit">Filter</button>
</form>
<nav class="mb-4 flex gap-2 text-sm" aria-label="Product lists">
    <a href="<?= e(route('admin.products.index')) ?>" class="rounded-full px-3 py-1 font-semibold no-underline <?= ! $archived ? 'bg-navy text-white' : 'bg-white text-navy' ?>">Current</a>
    <a href="<?= e(route('admin.products.index', ['archived' => 1])) ?>" class="rounded-full px-3 py-1 font-semibold no-underline <?= $archived ? 'bg-navy text-white' : 'bg-white text-navy' ?>">Archived</a>
</nav>
<?php if ($products->isEmpty()): ?>
    <?= component('components/empty-state', ['title' => 'No products', 'icon' => 'glasses']) ?>
<?php else: ?>
    <div class="card overflow-x-auto">
        <table class="table-admin">
            <thead><tr><th scope="col">Product</th><th scope="col">Category</th><th scope="col">Availability label</th><th scope="col">Price</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody class="divide-y divide-navy/10 bg-white">
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td class="flex items-center gap-3">
                            <img src="<?= e(App\Services\ImageUploader::url($p->image_path) ?? asset('images/placeholder-frame.svg')) ?>" alt="" class="h-10 w-14 rounded object-cover">
                            <span><span class="font-semibold text-navy"><?= e($p->name) ?></span><span class="block text-xs"><?= e($p->brand) ?></span></span>
                        </td>
                        <td><?= e($p->category?->name) ?></td>
                        <td><?= e($p->availability_status instanceof App\Enums\ProductAvailability ? $p->availability_status->label() : $p->availability_status) ?></td>
                        <td><?= e(is_null($p->price) ? '—' : 'GH₵ '.number_format($p->price, 2)) ?></td>
                        <td><?= component('components/admin/publish-badge', ['published' => $p->is_published, 'archived' => $p->trashed()]) ?></td>
                        <td class="whitespace-nowrap text-right">
                            <?php if ($p->trashed()): ?>
                                <?= component('components/admin/delete-button', ['action' => route('admin.products.restore', $p->id), 'method' => 'PATCH', 'label' => 'Restore', 'confirm' => 'Restore this product as a draft?', 'class' => 'btn-secondary btn-sm']) ?>
                            <?php else: ?>
                                <a href="<?= e(route('admin.products.edit', $p->id)) ?>" class="btn-secondary btn-sm">Edit</a>
                                <?= component('components/admin/delete-button', ['action' => route('admin.products.destroy', $p->id), 'label' => 'Archive', 'confirm' => 'Archive this product? It will be unpublished.']) ?>
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?= $products->links() ?>
<?php endif ?>
