<?php $this->layout('layouts/admin', ['title' => 'Edit image']) ?>
<?php $this->start('breadcrumb') ?><a href="<?= e(route('admin.media.index', ['folder' => $item->folder])) ?>">Media library</a><?php $this->stop() ?>
<div class="grid gap-6 lg:grid-cols-[2fr_3fr]">
    <div class="card overflow-hidden">
        <img src="<?= e($item->url()) ?>" alt="<?= e($item->alt_text ?? '') ?>" class="w-full bg-sand object-contain">
        <dl class="space-y-1 p-4 text-sm">
            <div><dt class="inline font-semibold text-navy">Size:</dt> <dd class="inline"><?= e($item->humanSize()) ?><?php if ($item->width): ?> · <?= e($item->width) ?>×<?= e($item->height) ?> px <?php endif ?></dd></div>
            <div><dt class="inline font-semibold text-navy">Uploaded:</dt> <dd class="inline"><?= e($item->created_at?->format('j M Y, H:i')) ?><?php if ($item->uploader): ?> by <?= e($item->uploader->name) ?><?php endif ?></dd></div>
            <div><dt class="font-semibold text-navy">Link:</dt> <dd class="break-all"><a href="<?= e($item->url()) ?>" target="_blank" rel="noopener"><?= e($item->url()) ?></a></dd></div>
        </dl>
    </div>
    <div class="space-y-6">
        <form method="POST" action="<?= e(route('admin.media.update', $item->id)) ?>" class="card space-y-5 p-6" novalidate>
            <?= csrf_field() ?><?= method_field('PATCH') ?>
            <?= component('components/form/input', ['name' => 'original_name', 'label' => 'Name', 'required' => true, 'value' => $item->original_name]) ?>
            <?= component('components/form/input', ['name' => 'alt_text', 'label' => 'Description (alt text)', 'value' => $item->alt_text, 'hint' => 'Describes the picture for people using screen readers.']) ?>
            <?= component('components/form/select', ['name' => 'folder', 'label' => 'Folder', 'required' => true, 'options' => $folders, 'value' => $item->folder]) ?>
            <button class="btn-primary" type="submit">Save</button>
        </form>
        <div class="card space-y-3 p-6">
            <h2 class="text-lg font-semibold">Where this image is used</h2>
            <?php if ($usages): ?>
                <ul class="list-disc pl-5 text-sm"><?php foreach ($usages as $use): ?><li><?= e($use) ?></li><?php endforeach ?></ul>
                <p class="text-sm">Choose a different image in those places before deleting this one.</p>
            <?php else: ?>
                <p class="text-sm">Not used anywhere on the website.</p>
                <?= component('components/admin/delete-button', ['action' => route('admin.media.destroy', $item->id), 'label' => 'Delete image', 'confirm' => 'Delete this image permanently?', 'class' => 'btn-danger']) ?>
            <?php endif ?>
        </div>
    </div>
</div>
