<?php
/**
 * Select with label, hint and error.
 * Data: $name, $label, $options ([value => label]), $value, $placeholder (first empty option), $hint, $required, $id,
 *       $class (wrapper), $attrs (raw attributes for <select>), $slot (extra raw <option> HTML).
 */
require __DIR__.'/_field.php';
$value ??= null;
$current = old($key, $value instanceof BackedEnum ? $value->value : $value);
$current = $current === null ? '' : (string) $current;
?>
<div class="<?= e($class ?? '') ?>">
    <label for="<?= e($id) ?>" class="form-label"><?= e($label) ?><?php if (! empty($required)): ?> <span class="text-red-700" aria-hidden="true">*</span><span class="sr-only">(required)</span><?php endif ?></label>
    <select id="<?= e($id) ?>" name="<?= e($name) ?>" <?= ! empty($required) ? 'required' : '' ?>
        <?= $describedBy ? 'aria-describedby="'.e($describedBy).'"' : '' ?>
        <?= $fieldError ? 'aria-invalid="true"' : '' ?>
        class="form-input" <?= $attrs ?? '' ?>>
        <?php if (isset($placeholder)): ?><option value=""><?= e($placeholder) ?></option><?php endif ?>
        <?php foreach ($options ?? [] as $optValue => $optLabel): ?>
            <option value="<?= e($optValue) ?>" <?= $current === (string) $optValue ? 'selected' : '' ?>><?= e($optLabel) ?></option>
        <?php endforeach ?>
        <?= $slot ?? '' ?>
    </select>
    <?php if (! empty($hint)): ?><p id="<?= e($id) ?>-hint" class="form-hint"><?= e($hint) ?></p><?php endif ?>
    <?php if ($fieldError): ?><p id="<?= e($id) ?>-error" class="form-error"><?= icon('alert', 'mt-0.5 h-4 w-4 shrink-0') ?> <?= e($fieldError) ?></p><?php endif ?>
</div>
