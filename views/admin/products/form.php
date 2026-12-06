<?php $this->layout('layouts/admin', ['title' => $product->exists ? 'Edit product' : 'New product']) ?>
<?php $this->start('breadcrumb') ?><a href="<?= e(route('admin.products.index')) ?>">Products</a><?php $this->stop() ?>
<?php if ($categories === []): ?>
    <?= component('components/alert', ['type' => 'warning', 'title' => 'Create a category first', 'slot' => 'Products must belong to a category. <a href="'.e(route('admin.categories.create')).'">Create a category</a>.']) ?>
<?php else: ?>
<form method="POST" action="<?= e($product->exists ? route('admin.products.update', $product->id) : route('admin.products.store')) ?>" enctype="multipart/form-data" class="grid gap-6 xl:grid-cols-3" novalidate>
    <?= csrf_field() ?>
    <?php if ($product->exists): ?><?= method_field('PUT') ?><?php endif ?>
    <div class="card space-y-5 p-6 xl:col-span-2">
        <?= component('components/form/input', ['name' => 'name', 'label' => 'Product name', 'required' => true, 'value' => $product->name]) ?>
        <?= component('components/form/input', ['name' => 'slug', 'label' => 'URL slug', 'value' => $product->slug, 'hint' => 'Leave blank to generate from the name.']) ?>
        <div class="grid gap-5 sm:grid-cols-2">
            <?= component('components/form/select', ['name' => 'product_category_id', 'label' => 'Category', 'required' => true, 'options' => $categories, 'value' => $product->product_category_id, 'placeholder' => 'Choose a category']) ?>
            <?= component('components/form/input', ['name' => 'brand', 'label' => 'Brand', 'value' => $product->brand]) ?>
        </div>
        <?= component('components/form/textarea', ['name' => 'short_description', 'label' => 'Short description', 'rows' => 2, 'attrs' => 'maxlength="300"', 'value' => $product->short_description]) ?>
        <?= component('components/form/textarea', ['name' => 'description', 'label' => 'Full description', 'rows' => 6, 'value' => $product->description]) ?>
        <?= component('components/admin/image-field', ['current' => $product->image_path, 'folder' => 'products', 'tip' => 'For a sharp product page, use a photo at least 1500 pixels wide on a plain light background.']) ?>
    </div>
    <div class="space-y-6">
        <div class="card space-y-4 p-6">
            <h2 class="font-semibold">Publishing</h2>
            <?= component('components/form/checkbox', ['name' => 'is_published', 'label' => 'Published in the catalogue', 'checked' => (bool) $product->is_published, 'hint' => 'Ticked: shown on the website. Unticked: saved as a draft that only staff can see.']) ?>
            <?= component('components/form/select', ['name' => 'availability_status', 'label' => 'Availability label', 'required' => true, 'options' => App\Enums\ProductAvailability::options(), 'value' => $product->availability_status, 'hint' => 'Shown when the product is not sold online.']) ?>
            <?= component('components/form/input', ['name' => 'price', 'type' => 'number', 'attrs' => 'step="0.01" min="0"', 'label' => 'Price (GH₵)', 'value' => $product->getRaw('price'), 'hint' => 'Leave blank unless the centre has approved a price. Required to sell online.']) ?>
        </div>
        <div class="card space-y-4 p-6">
            <h2 class="font-semibold">Online shop</h2>
            <?php if ($product->exists): ?>
                <?php $blockers = $product->purchaseBlockers(); ?>
                <?php if ($blockers): ?>
                    <?= component('components/alert', ['type' => 'warning', 'title' => 'Not on sale online yet', 'slot' => '<ul class="list-disc pl-5">'.implode('', array_map(fn ($r) => '<li>'.e($r).'</li>', $blockers)).'</ul>']) ?>
                <?php else: ?>
                    <?= component('components/alert', ['type' => 'success', 'slot' => 'Customers can buy this product online.']) ?>
                <?php endif ?>
            <?php endif ?>
            <?= component('components/form/checkbox', ['name' => 'is_purchasable', 'label' => 'Sell online (customers add to cart and pay)', 'checked' => (bool) $product->is_purchasable, 'hint' => 'On by default: every published product with a price can be bought online. Untick only for items customers must ask about first.']) ?>
            <?= component('components/form/input', ['name' => 'stock_quantity', 'type' => 'number', 'attrs' => 'min="0"', 'label' => 'Stock available online', 'value' => $product->stock_quantity, 'hint' => 'Leave blank if you do not track stock. When set, it goes down with each paid order and the product cannot be bought at 0.']) ?>
        </div>
        <div class="flex gap-3"><button class="btn-primary" type="submit">Save product</button><a href="<?= e(route('admin.products.index')) ?>" class="btn-secondary">Cancel</a></div>
    </div>
</form>
<?php endif ?>
