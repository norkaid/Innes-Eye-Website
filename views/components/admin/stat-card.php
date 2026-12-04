<?php /** Data: $label, $value, $icon ('info'), $href, $note. */ ?>
<div class="card relative p-5">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold"><?= e($label) ?></p>
            <p class="mt-1 text-3xl font-bold text-navy"><?= e(is_numeric($value) ? number_format((float) $value) : $value) ?></p>
            <?php if (! empty($note)): ?><p class="mt-1 text-xs"><?= e($note) ?></p><?php endif ?>
        </div>
        <span class="rounded-lg bg-sky p-2 text-teal-700"><?= icon($icon ?? 'info') ?></span>
    </div>
    <?php if (! empty($href)): ?><a href="<?= e($href) ?>" class="mt-3 inline-flex text-sm font-semibold after:absolute after:inset-0">View <span class="sr-only"><?= e($label) ?></span></a><?php endif ?>
</div>
