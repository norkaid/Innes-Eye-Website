<?php
/** Data: $name, $label, $value, $hint, $required, $rows (5), $id, $class (wrapper), $attrs, $before (raw HTML above the box). */
require __DIR__.'/_field.php';
$rows ??= 5;
?>
<div class="<?= e($class ?? '') ?>">
    <label for="<?= e($id) ?>" class="form-label"><?= e($label) ?><?php if (! empty($required)): ?> <span class="text-red-700" aria-hidden="true">*</span><span class="sr-only">(required)</span><?php else: ?> <span class="font-normal text-slate">(optional)</span><?php endif ?></label>
    <?= $before ?? '' ?>
    <textarea id="<?= e($id) ?>" name="<?= e($name) ?>" rows="<?= (int) $rows ?>" <?= ! empty($required) ? 'required' : '' ?>
        <?= $describedBy ? 'aria-describedby="'.e($describedBy).'"' : '' ?>
        <?= $fieldError ? 'aria-invalid="true"' : '' ?>
        class="form-input" <?= $attrs ?? '' ?>><?= e(old($key, $value ?? null)) ?></textarea>
    <?php if (! empty($hint)): ?><p id="<?= e($id) ?>-hint" class="form-hint"><?= e($hint) ?></p><?php endif ?>
    <?php if ($fieldError): ?><p id="<?= e($id) ?>-error" class="form-error"><?= icon('alert', 'mt-0.5 h-4 w-4 shrink-0') ?> <?= e($fieldError) ?></p><?php endif ?>
</div>
