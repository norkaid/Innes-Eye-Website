<?php $this->layout('layouts/admin', ['title' => 'Media library']) ?>
<?php $problems = App\Services\ImageUploader::serverProblems(); ?>
<?php if ($problems): ?>
    <?= component('components/alert', ['type' => 'error', 'title' => 'Uploads are limited by this server\'s PHP settings', 'class' => 'mb-6', 'slot' =>
        '<ul class="mt-1 list-disc space-y-1 pl-5">'.implode('', array_map(fn ($p) => '<li>'.e($p).'</li>', $problems)).'</ul>'
        .'<p class="mt-2">After saving the file, restart the site: stop it (Ctrl+C) and start it again with <code>php -S localhost:8000 -t public server.php</code>, or restart Apache in the XAMPP control panel. On a live server, change these in the host's PHP options (control panel or php.ini).</p>']) ?>
<?php endif ?>
<form method="POST" action="<?= e(route('admin.media.store')) ?>" enctype="multipart/form-data" class="card mb-6 space-y-4 p-6" novalidate>
    <?= csrf_field() ?>
    <h2 class="text-lg font-semibold">Upload images</h2>
    <p class="text-sm">Upload the logo, photos of glasses and frames, branch photos and other pictures. Choose a folder to keep them organised. Up to 20 files at once; JPG, PNG or WebP, up to <?= e(App\Services\ImageUploader::maxLabel()) ?> each. Large photos are shrunk automatically to <?= e(config('innes.uploads.max_dimension')) ?> pixels wide. Use only images the centre owns or has licensed.</p>
    <div class="grid gap-4 md:grid-cols-3">
        <?= component('components/form/select', ['name' => 'folder', 'label' => 'Folder', 'required' => true, 'options' => $folders, 'value' => $folder ?? 'products']) ?>
        <?= component('components/form/input', ['name' => 'alt_text', 'label' => 'Description (alt text)', 'hint' => 'Describes the picture for screen readers, e.g. “Black rectangular acetate frame”.']) ?>
        <div>
            <label for="f-files" class="form-label">Images</label>
            <input id="f-files" type="file" name="files[]" multiple required accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                class="block w-full text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-navy file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-navy-700">
            <?php foreach (errors() as $key => $messages): ?>
                <?php if ($key === 'files' || str_starts_with((string) $key, 'files.')): ?>
                    <p class="form-error"><?= icon('alert', 'mt-0.5 h-4 w-4 shrink-0') ?> <?= e($messages[0] ?? '') ?></p>
                <?php endif ?>
            <?php endforeach ?>
        </div>
    </div>
    <button class="btn-primary" type="submit"><?= icon('plus', 'h-4 w-4') ?> Upload</button>
</form>

<nav class="mb-4 flex flex-wrap gap-2 text-sm" aria-label="Media folders">
    <a href="<?= e(route('admin.media.index')) ?>" class="rounded-full px-3 py-1 font-semibold no-underline <?= ! $folder ? 'bg-navy text-white' : 'bg-white text-navy' ?>">All (<?= e(array_sum($counts)) ?>)</a>
    <?php foreach ($folders as $key => $label): ?>
        <a href="<?= e(route('admin.media.index', ['folder' => $key])) ?>" class="rounded-full px-3 py-1 font-semibold no-underline <?= $folder === $key ? 'bg-navy text-white' : 'bg-white text-navy' ?>"><?= e($label) ?> (<?= e($counts[$key] ?? 0) ?>)</a>
    <?php endforeach ?>
</nav>

<form method="GET" action="<?= e(route('admin.media.index')) ?>" role="search" class="mb-4 flex flex-wrap items-end gap-3">
    <?php if ($folder): ?><input type="hidden" name="folder" value="<?= e($folder) ?>"><?php endif ?>
    <div class="min-w-56 flex-1"><label for="q" class="sr-only">Search images</label><input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Search by file name or description" class="form-input"></div>
    <button class="btn-secondary" type="submit"><?= icon('search', 'h-4 w-4') ?> Search</button>
</form>

<?php if ($media->isEmpty()): ?>
    <?= component('components/empty-state', ['title' => 'No images here yet', 'icon' => 'glasses', 'slot' => 'Upload images with the form above.']) ?>
<?php else: ?>
    <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
        <?php foreach ($media as $item): ?>
            <li class="card flex flex-col overflow-hidden" x-data="{ copied: false }">
                <a href="<?= e($item->url()) ?>" target="_blank" rel="noopener" class="block bg-sand">
                    <img src="<?= e($item->url()) ?>" alt="<?= e($item->alt_text ?? '') ?>" loading="lazy" class="aspect-square w-full object-contain">
                </a>
                <div class="flex flex-1 flex-col gap-1 p-3 text-xs">
                    <p class="truncate font-semibold text-navy" title="<?= e($item->original_name) ?>"><?= e($item->original_name) ?></p>
                    <p><?= e($item->folderLabel()) ?> · <?= e($item->humanSize()) ?><?php if ($item->width): ?> · <?= e($item->width) ?>×<?= e($item->height) ?><?php endif ?></p>
                    <div class="mt-auto flex flex-wrap gap-1 pt-2">
                        <button type="button" class="btn-secondary btn-sm" @click="navigator.clipboard.writeText(<?= e(json_encode($item->url())) ?>); copied = true; setTimeout(() => copied = false, 1500)">
                            <span x-text="copied ? 'Copied' : 'Copy link'">Copy link</span>
                        </button>
                        <a href="<?= e(route('admin.media.edit', $item->id)) ?>" class="btn-secondary btn-sm">Edit</a>
                    </div>
                </div>
            </li>
        <?php endforeach ?>
    </ul>
    <div class="mt-6"><?= $media->links() ?></div>
<?php endif ?>
