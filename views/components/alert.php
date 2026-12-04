<?php
/** Data: $type (success|error|warning|info), $title (optional), $slot (HTML, already escaped), $class (extra classes). */
$type ??= 'info';
$styles = [
    'success' => ['bg-teal-50 border-teal text-navy', 'check', 'Success'],
    'error' => ['bg-red-50 border-red-700 text-red-900', 'alert', 'Error'],
    'warning' => ['bg-amber-50 border-amber-500 text-amber-ink', 'alert', 'Important'],
    'info' => ['bg-sky border-navy/30 text-navy', 'info', 'Note'],
][$type];
?>
<div class="flex gap-3 rounded-lg border-l-4 p-4 <?= $styles[0] ?> <?= e($class ?? '') ?>" role="<?= in_array($type, ['error', 'warning'], true) ? 'alert' : 'status' ?>">
    <?= icon($styles[1], 'mt-0.5 h-5 w-5 shrink-0') ?>
    <div class="text-sm leading-6">
        <p class="font-semibold"><?= e($title ?? $styles[2]) ?></p>
        <div><?= $slot ?? '' ?></div>
    </div>
</div>
