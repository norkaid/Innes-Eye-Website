<?php /** Data: $items ([label => url or null for the current page]). */ ?>
<ol class="flex flex-wrap items-center gap-1 text-slate">
    <li><a href="<?= e(route('home')) ?>" class="text-teal-700">Home</a></li>
    <?php foreach ($items as $label => $url): ?>
        <li aria-hidden="true">/</li>
        <li><?php if ($url): ?><a href="<?= e($url) ?>" class="text-teal-700"><?= e($label) ?></a><?php else: ?><span aria-current="page"><?= e($label) ?></span><?php endif ?></li>
    <?php endforeach ?>
</ol>
