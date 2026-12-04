<?php $this->layout('layouts/admin', ['title' => $category->exists ? 'Edit category' : 'New category']) ?>
<?php $this->start('breadcrumb') ?><a href="<?= e(route('admin.categories.index')) ?>">Product categories</a><?php $this->stop() ?>
<form method="POST" action="<?= e($category->exists ? route('admin.categories.update', $category->id) : route('admin.categories.store')) ?>" class="card max-w-2xl space-y-5 p-6" novalidate>
    <?= csrf_field() ?>
    <?php if ($category->exists): ?><?= method_field('PUT') ?><?php endif ?>
    <?= component('components/form/input', ['name' => 'name', 'label' => 'Name', 'required' => true, 'value' => $category->name]) ?>
    <?= component('components/form/input', ['name' => 'slug', 'label' => 'URL slug', 'value' => $category->slug, 'hint' => 'Leave blank to generate from the name.']) ?>
    <?= component('components/form/textarea', ['name' => 'description', 'label' => 'Description', 'rows' => 3, 'value' => $category->description]) ?>
    <?= component('components/form/input', ['name' => 'display_order', 'type' => 'number', 'attrs' => 'min="0"', 'label' => 'Display order', 'value' => $category->display_order ?? 0]) ?>
    <?= component('components/form/checkbox', ['name' => 'is_active', 'label' => 'Visible in the public catalogue', 'checked' => (bool) $category->is_active]) ?>
    <div class="flex gap-3"><button class="btn-primary" type="submit">Save category</button><a href="<?= e(route('admin.categories.index')) ?>" class="btn-secondary">Cancel</a></div>
</form>
