<?php $this->layout('layouts/admin', ['title' => $service->exists ? 'Edit service' : 'New service']) ?>
<?php $this->start('breadcrumb') ?><a href="<?= e(route('admin.services.index')) ?>">Services</a><?php $this->stop() ?>
<form method="POST" action="<?= e($service->exists ? route('admin.services.update', $service->id) : route('admin.services.store')) ?>" enctype="multipart/form-data" class="grid gap-6 xl:grid-cols-3" novalidate>
    <?= csrf_field() ?>
    <?php if ($service->exists): ?><?= method_field('PUT') ?><?php endif ?>
    <div class="card space-y-5 p-6 xl:col-span-2">
        <?= component('components/form/input', ['name' => 'name', 'label' => 'Service name', 'required' => true, 'value' => $service->name]) ?>
        <?= component('components/form/input', ['name' => 'slug', 'label' => 'URL slug', 'value' => $service->slug, 'hint' => 'Leave blank to generate from the name. Letters, numbers and dashes only.']) ?>
        <?= component('components/form/textarea', ['name' => 'short_description', 'label' => 'Short description', 'required' => true, 'rows' => 2, 'attrs' => 'maxlength="300"', 'value' => $service->short_description, 'hint' => 'Shown on service cards. Must be approved by the centre.']) ?>
        <?= component('components/form/textarea', ['name' => 'description', 'label' => 'What the service involves', 'rows' => 8, 'value' => $service->description]) ?>
        <?= component('components/form/textarea', ['name' => 'preparation', 'label' => 'Preparation information (supplied by the clinic)', 'rows' => 4, 'value' => $service->preparation]) ?>
        <?= component('components/form/input', ['name' => 'booking_fee', 'type' => 'number', 'attrs' => 'step="0.01" min="0"', 'label' => 'Consultation fee for this service (GH₵)', 'value' => $service->getRaw('booking_fee'), 'hint' => 'Leave blank to use the standard consultation fee from Settings. Customers pay the deposit percentage of this fee online when booking.']) ?>
        <?= component('components/admin/image-field', ['current' => $service->image_path, 'folder' => 'services']) ?>
    </div>
    <div class="space-y-6">
        <div class="card space-y-4 p-6">
            <h2 class="font-semibold">Publishing</h2>
            <?= component('components/form/checkbox', ['name' => 'is_published', 'label' => 'Published on the website', 'checked' => (bool) $service->is_published, 'hint' => 'Only publish services confirmed by the centre.']) ?>
            <?= component('components/form/input', ['name' => 'display_order', 'type' => 'number', 'label' => 'Display order', 'attrs' => 'min="0"', 'value' => $service->display_order ?? 0]) ?>
        </div>
        <fieldset class="card space-y-3 p-6">
            <legend class="sr-only">Branches offering this service</legend>
            <h2 class="font-semibold" aria-hidden="true">Offered at</h2>
            <?php if ($branches === []): ?>
                <p class="text-sm">Create a branch first.</p>
            <?php endif ?>
            <?php foreach ($branches as $b): ?>
                <?= component('components/form/checkbox', ['name' => 'branches[]', 'value' => (string) $b->id, 'label' => $b->name.($b->is_active ? '' : ' (inactive)'), 'checked' => in_array((int) $b->id, $selected, true)]) ?>
            <?php endforeach ?>
            <?php if ($err = error('branches')): ?><p class="form-error"><?= e($err) ?></p><?php endif ?>
        </fieldset>
        <div class="flex gap-3"><button class="btn-primary" type="submit">Save service</button><a href="<?= e(route('admin.services.index')) ?>" class="btn-secondary">Cancel</a></div>
    </div>
</form>
