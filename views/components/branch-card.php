<?php
/** Image tile for a branch. Data: $branch (App\Models\Branch), $heading ('h2'), $delay (seconds, for data-reveal). */
$heading ??= 'h2';
$pic = picture($branch->image_path, $branch->name, 'store', (int) $branch->id);
$place = implode(', ', array_filter([$branch->city, $branch->region]));
?>
<a href="<?= e(route('branches.show', $branch->slug)) ?>" class="ie-tile" data-reveal style="--d:<?= e((string) ($delay ?? 0)) ?>s">
    <div class="ie-tile__img">
        <?php if ($place): ?><span class="ie-tile__tags"><span class="ie-tag"><?= e($place) ?></span></span><?php endif ?>
        <?= img_tag($pic, '', '(min-width: 640px) 50vw, 100vw') ?>
    </div>
    <<?= $heading ?> class="ie-h3 ie-tile__title"><?= e($branch->name) ?></<?= $heading ?>>
    <?php if ($branch->address || $branch->phone): ?>
        <p class="ie-tile__text"><?= e($branch->address ?? '') ?><?php if ($branch->address && $branch->phone): ?><br><?php endif ?><?php if ($branch->phone): ?><span class="ie-sr">Phone: </span><?= e($branch->phone) ?><?php endif ?></p>
    <?php endif ?>
    <span class="ie-link"><span>Hours, services &amp; directions</span> <svg class="ie-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
</a>
