<?php
/**
 * Checkbox. For a single yes/no field a hidden "0" is sent when unticked.
 * For a list use name="services[]" with a $value per box.
 * Data: $name, $label, $checked (bool), $hint, $value ('1'), $id, $class (wrapper), $attrs.
 */
use App\Core\Str;

$value ??= '1';
$key = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
$id ??= 'f-'.Str::slug($key.'-'.$value);
$isArray = str_ends_with($name, '[]');
$base = $isArray ? substr($name, 0, -2) : $key;
if (! has_old_input()) {
    $isChecked = ! empty($checked);
} elseif ($isArray) {
    $isChecked = in_array((string) $value, array_map('strval', (array) old($base, [])), true);
} else {
    $isChecked = (bool) old($key);
}
$fieldError = error($isArray ? $base : $key);
?>
<div class="flex items-start gap-3 <?= e($class ?? '') ?>">
    <?php if (! $isArray): ?><input type="hidden" name="<?= e($name) ?>" value="0"><?php endif ?>
    <input id="<?= e($id) ?>" type="checkbox" name="<?= e($name) ?>" value="<?= e($value) ?>" <?= $isChecked ? 'checked' : '' ?>
        <?= ! empty($hint) ? 'aria-describedby="'.e($id).'-hint"' : '' ?>
        class="mt-1 h-4 w-4 rounded border-slate/50 text-teal focus:ring-teal" <?= $attrs ?? '' ?>>
    <div>
        <label for="<?= e($id) ?>" class="text-sm font-semibold text-navy"><?= e($label) ?></label>
        <?php if (! empty($hint)): ?><p id="<?= e($id) ?>-hint" class="text-sm text-slate"><?= e($hint) ?></p><?php endif ?>
        <?php if ($fieldError): ?><p class="form-error"><?= e($fieldError) ?></p><?php endif ?>
    </div>
</div>
