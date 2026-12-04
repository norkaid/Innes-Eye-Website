<?php /** Data: $title, $icon ('search'), $slot (raw HTML), $class. */ ?>
<div class="rounded-2xl border-2 border-dashed border-navy/15 bg-white px-6 py-14 text-center <?= e($class ?? '') ?>">
    <?= icon($icon ?? 'search', 'mx-auto h-10 w-10 text-teal') ?>
    <h3 class="mt-3 text-lg font-semibold"><?= e($title) ?></h3>
    <?php if (! empty($slot) && trim($slot) !== ''): ?><div class="mx-auto mt-2 max-w-md text-sm"><?= $slot ?></div><?php endif ?>
</div>
