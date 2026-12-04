<?php
/**
 * Plain page heading (Neuralink style). Data: $title, $intro, $eyebrow, $breadcrumbs ([label => url|null]), $slot (raw HTML).
 * $tone is accepted for older callers and ignored.
 */
?>
<section class="ie-pagehead">
    <div class="ie-container">
        <?php if (! empty($breadcrumbs)): ?>
            <nav aria-label="Breadcrumb">
                <ol class="ie-crumbs">
                    <li><a href="<?= e(route('home')) ?>">Home</a></li>
                    <?php foreach ($breadcrumbs as $label => $url): ?>
                        <li><?php if ($url): ?><a href="<?= e($url) ?>"><?= e($label) ?></a><?php else: ?><span aria-current="page"><?= e($label) ?></span><?php endif ?></li>
                    <?php endforeach ?>
                </ol>
            </nav>
        <?php endif ?>
        <?php if (! empty($eyebrow)): ?><p class="ie-eyebrow"><?= e($eyebrow) ?></p><?php endif ?>
        <h1 class="ie-h1"><?= e($title) ?></h1>
        <?php if (! empty($intro)): ?><p class="ie-lead"><?= e($intro) ?></p><?php endif ?>
        <?= $slot ?? '' ?>
    </div>
</section>
