<?php
/**
 * Radio grid for choosing a media library image (or none). Submits the media id, or "none".
 * Data: $name, $label, $current (stored path or null), $items (list of Media), $hint.
 */
$current ??= null;
$hint ??= null;
?>
<fieldset>
    <legend class="form-label"><?= e($label) ?></legend>
    <?php if ($hint): ?><p class="form-hint mb-2"><?= e($hint) ?></p><?php endif ?>
    <div class="grid max-h-72 grid-cols-3 gap-2 overflow-y-auto sm:grid-cols-5 lg:grid-cols-6">
        <label class="flex cursor-pointer items-center justify-center rounded-lg border border-navy/15 p-2 text-center text-xs has-[:checked]:border-teal has-[:checked]:ring-2 has-[:checked]:ring-teal">
            <input type="radio" name="<?= e($name) ?>" value="none" class="sr-only"<?= ! $current ? ' checked' : '' ?>>
            Standard image
        </label>
        <?php foreach ($items as $m): ?>
            <label class="cursor-pointer overflow-hidden rounded-lg border border-navy/15 has-[:checked]:border-teal has-[:checked]:ring-2 has-[:checked]:ring-teal" title="<?= e($m->original_name) ?>">
                <input type="radio" name="<?= e($name) ?>" value="<?= e($m->id) ?>" class="sr-only"<?= $current === $m->path ? ' checked' : '' ?>>
                <img src="<?= e($m->url()) ?>" alt="<?= e($m->alt_text ?: $m->original_name) ?>" loading="lazy" class="aspect-[4/3] w-full bg-sand object-cover">
            </label>
        <?php endforeach ?>
    </div>
    <?php if ($err = error($name)): ?><p class="form-error"><?= icon('alert', 'mt-0.5 h-4 w-4 shrink-0') ?> <?= e($err) ?></p><?php endif ?>
</fieldset>
