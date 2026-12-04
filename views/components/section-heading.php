<?php /** Data: $title, $eyebrow, $intro, $id, $class. */ ?>
<div class="max-w-2xl <?= e($class ?? '') ?>">
    <?php if (! empty($eyebrow)): ?><p class="text-sm font-semibold uppercase tracking-wider text-teal-700"><?= e($eyebrow) ?></p><?php endif ?>
    <h2 <?= ! empty($id) ? 'id="'.e($id).'"' : '' ?> class="mt-1 font-display text-2xl font-bold sm:text-3xl"><?= e($title) ?></h2>
    <?php if (! empty($intro)): ?><p class="mt-3 leading-7"><?= e($intro) ?></p><?php endif ?>
</div>
