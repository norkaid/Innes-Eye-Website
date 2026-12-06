<?php
/**
 * Image upload / media-library picker for content forms.
 * Data: $name ('image'), $label ('Image'), $current (stored path or null), $folder ('general').  $tip: optional extra advice shown in the hint.
 */
$name ??= 'image';
$label ??= 'Image';
$current ??= null;
$folder ??= 'general';
$tip ??= null;
$library = App\Models\Media::query()
    ->orderByRaw('case when `folder` = '.App\Core\DB::pdo()->quote((string) $folder).' then 0 else 1 end')
    ->latest()->orderByDesc('id')->limit(60)->get();
$selected = (int) old('image_media_id');
$fieldError = error($name);
?>
<div>
    <label for="f-<?= e($name) ?>" class="form-label"><?= e($label) ?> <span class="font-normal text-slate">(optional)</span></label>
    <?php if ($current): ?>
        <img src="<?= e(App\Services\ImageUploader::url($current)) ?>" alt="Current image" class="mb-3 h-32 rounded-lg border border-navy/10 object-cover">
        <?= component('components/form/checkbox', ['name' => 'remove_image', 'label' => 'Remove current image', 'class' => 'mb-3']) ?>
    <?php endif ?>
    <input id="f-<?= e($name) ?>" type="file" name="<?= e($name) ?>" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" aria-describedby="f-<?= e($name) ?>-hint<?= $fieldError ? ' f-'.e($name).'-error' : '' ?>"<?= $fieldError ? ' aria-invalid="true"' : '' ?>
        class="block w-full text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-navy file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-navy-700">
    <p id="f-<?= e($name) ?>-hint" class="form-hint">Upload a new picture (JPG, PNG or WebP, up to <?= e(App\Services\ImageUploader::maxLabel()) ?>; large photos are shrunk automatically and added to the media library), or choose one already in the library below. Use only images the centre owns or has licensed.<?php if ($tip): ?> <strong><?= e($tip) ?></strong><?php endif ?></p>
    <?php if ($fieldError): ?><p id="f-<?= e($name) ?>-error" class="form-error"><?= icon('alert', 'mt-0.5 h-4 w-4 shrink-0') ?> <?= e($fieldError) ?></p><?php endif ?>

    <?php if ($library !== []): ?>
        <details class="mt-3 rounded-lg border border-navy/10 bg-white p-3"<?= $selected ? ' open' : '' ?>>
            <summary class="cursor-pointer text-sm font-semibold text-navy">Choose from media library (<?= count($library) ?>)</summary>
            <fieldset class="mt-3">
                <legend class="sr-only">Media library images</legend>
                <div class="grid max-h-80 grid-cols-3 gap-2 overflow-y-auto sm:grid-cols-4 md:grid-cols-6">
                    <label class="flex cursor-pointer flex-col items-center justify-center rounded-lg border border-navy/15 p-2 text-center text-xs has-[:checked]:border-teal has-[:checked]:ring-2 has-[:checked]:ring-teal">
                        <input type="radio" name="image_media_id" value="" class="sr-only"<?= ! $selected ? ' checked' : '' ?>>
                        Keep as is
                    </label>
                    <?php foreach ($library as $m): ?>
                        <label class="cursor-pointer overflow-hidden rounded-lg border border-navy/15 has-[:checked]:border-teal has-[:checked]:ring-2 has-[:checked]:ring-teal" title="<?= e($m->original_name) ?>">
                            <input type="radio" name="image_media_id" value="<?= e($m->id) ?>" class="sr-only"<?= $selected === (int) $m->id ? ' checked' : '' ?>>
                            <img src="<?= e($m->url()) ?>" alt="<?= e($m->alt_text ?: $m->original_name) ?>" loading="lazy" class="aspect-square w-full bg-sand object-cover">
                        </label>
                    <?php endforeach ?>
                </div>
            </fieldset>
            <?php if ($err = error('image_media_id')): ?><p class="form-error"><?= icon('alert', 'mt-0.5 h-4 w-4 shrink-0') ?> <?= e($err) ?></p><?php endif ?>
        </details>
    <?php endif ?>
</div>
