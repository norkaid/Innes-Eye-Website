<?php
/**
 * Text input with label, hint and error.
 * Data: $name, $label, $type ('text'), $value, $hint, $required (bool), $id, $class (wrapper classes),
 *       $attrs (extra raw attributes for the <input>, e.g. 'autocomplete="email" maxlength="150"').
 */
$type ??= 'text';
require __DIR__.'/_field.php';
$current = $type === 'password' ? null : old($key, $value ?? null);
if ($current instanceof BackedEnum) {
    $current = $current->value;
}
if ($current instanceof DateTimeInterface) {
    $current = $current->format($type === 'date' ? 'Y-m-d' : ($type === 'datetime-local' ? 'Y-m-d\TH:i' : 'Y-m-d H:i'));
}
?>
<div class="<?= e($class ?? '') ?>">
    <label for="<?= e($id) ?>" class="form-label"><?= e($label) ?><?php if (! empty($required)): ?> <span class="text-red-700" aria-hidden="true">*</span><span class="sr-only">(required)</span><?php else: ?> <span class="font-normal text-slate">(optional)</span><?php endif ?></label>
    <input id="<?= e($id) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>"<?php if ($current !== null): ?> value="<?= e($current) ?>"<?php endif ?>
        <?= ! empty($required) ? 'required' : '' ?>
        <?= $describedBy ? 'aria-describedby="'.e($describedBy).'"' : '' ?>
        <?= $fieldError ? 'aria-invalid="true"' : '' ?>
        class="form-input" <?= $attrs ?? '' ?>>
    <?php if (! empty($hint)): ?><p id="<?= e($id) ?>-hint" class="form-hint"><?= e($hint) ?></p><?php endif ?>
    <?php if ($fieldError): ?><p id="<?= e($id) ?>-error" class="form-error"><?= icon('alert', 'mt-0.5 h-4 w-4 shrink-0') ?> <?= e($fieldError) ?></p><?php endif ?>
</div>
