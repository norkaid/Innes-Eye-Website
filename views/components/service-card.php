<?php
/** Image tile for a service. Data: $service (App\Models\Service), $heading ('h3'), $delay (seconds, for data-reveal). */
$heading ??= 'h3';
$pic = picture($service->image_path, $service->name, 'exam', (int) $service->id);
?>
<a href="<?= e(route('services.show', $service->slug)) ?>" class="ie-tile" data-reveal style="--d:<?= e((string) ($delay ?? 0)) ?>s">
    <div class="ie-tile__img"><?= img_tag($pic, '', '(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw') ?></div>
    <<?= $heading ?> class="ie-h3 ie-tile__title"><?= e($service->name) ?></<?= $heading ?>>
    <?php if ($service->short_description): ?><p class="ie-tile__text"><?= e($service->short_description) ?></p><?php endif ?>
    <span class="ie-link"><span>Learn more</span> <svg class="ie-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
</a>
