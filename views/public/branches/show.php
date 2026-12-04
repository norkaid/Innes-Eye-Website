<?php
/** One branch: picture, contact details, opening hours (today highlighted), services and booking. @var App\Models\Branch $branch */
$this->layout('layouts/public', ['title' => $branch->name, 'description' => 'Address, opening hours and services at '.$branch->name.'.', 'image' => App\Services\ImageUploader::url($branch->image_path)]);
$todayIso = now()->dayOfWeekIso();
$directions = $branch->directionsUrl();
$pic = picture($branch->image_path, 'Photo of '.$branch->name, 'store', (int) $branch->id);
$arrow = '<svg class="ie-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
$bookUrl = route('appointments.create', ['branch' => $branch->slug]);
?>
<?php ob_start() ?>
    <div class="ie-row" style="margin-top:36px">
        <a href="<?= e($bookUrl) ?>" class="ie-btn ie-btn--accent ie-btn--lg">Book at this branch <?= $arrow ?></a>
        <?php if ($directions): ?><a href="<?= e($directions) ?>" class="ie-btn ie-btn--ghost ie-btn--lg" target="_blank" rel="noopener">Get directions <?= icon('external', 'h-4 w-4') ?><span class="ie-sr">(opens in a new tab)</span></a><?php endif ?>
    </div>
<?php $actions = ob_get_clean() ?>
<?= component('components/page-header', [
    'title' => $branch->name,
    'eyebrow' => 'Branch',
    'intro' => implode(', ', array_filter([$branch->city, $branch->region])),
    'breadcrumbs' => ['Branches' => route('branches.index'), $branch->name => null],
    'slot' => $actions,
]) ?>

<div class="ie-container">
    <figure class="ie-figure ie-figure--wide" data-reveal="fade"><?= img_tag($pic, '', '100vw', false) ?></figure>
</div>

<section class="ie-section">
    <div class="ie-container ie-split">
        <div data-reveal>
            <p class="ie-eyebrow">Visit</p>
            <h2 class="ie-h2" style="margin-top:18px">Contact &amp; directions</h2>
            <?php if ($branch->description): ?><div class="ie-prose" style="margin-top:24px;font-size:17px"><p><?= nl2br(e($branch->description)) ?></p></div><?php endif ?>
            <table class="ie-rows" style="margin-top:32px">
                <caption class="ie-sr">Contact details for <?= e($branch->name) ?></caption>
                <tbody>
                    <?php if ($branch->address): ?><tr><th scope="row">Address</th><td><?= e($branch->address) ?></td></tr><?php endif ?>
                    <?php if ($branch->phone): ?><tr><th scope="row">Phone</th><td><a href="tel:<?= e(preg_replace('/[^+\d]/', '', (string) $branch->phone)) ?>"><?= e($branch->phone) ?></a></td></tr><?php endif ?>
                    <?php if ($branch->email): ?><tr><th scope="row">Email</th><td><a href="mailto:<?= e($branch->email) ?>"><?= e($branch->email) ?></a></td></tr><?php endif ?>
                    <?php if ($directions): ?><tr><th scope="row">Directions</th><td><a href="<?= e($directions) ?>" class="ie-link" target="_blank" rel="noopener"><span>Open in maps</span> <?= $arrow ?><span class="ie-sr">(opens in a new tab)</span></a></td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
        <div data-reveal style="--d:.1s">
            <p class="ie-eyebrow">Hours</p>
            <h2 class="ie-h2" style="margin-top:18px">Opening hours</h2>
            <?php if ($branch->openingHours): ?>
                <table class="ie-rows" style="margin-top:32px">
                    <caption class="ie-sr">Opening hours for <?= e($branch->name) ?></caption>
                    <tbody>
                        <?php foreach ($branch->openingHours as $h): $isToday = $todayIso === (int) $h->day_of_week; ?>
                            <tr<?= $isToday ? ' class="is-today"' : '' ?>>
                                <th scope="row"><?= e($h->dayName()) ?><?php if ($isToday): ?> <span class="ie-chip ie-chip--ok" style="margin-left:8px;height:22px">Today</span><?php endif ?></th>
                                <td class="ie-right"><?= e($h->display()) ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="ie-lead" style="margin-top:24px">Opening hours to be confirmed. Please call before visiting.</p>
            <?php endif ?>
        </div>
    </div>
</section>

<section class="ie-section ie-bg-chalk" aria-labelledby="services-heading">
    <div class="ie-container">
        <div class="ie-head" data-reveal>
            <div>
                <p class="ie-eyebrow">Services</p>
                <h2 id="services-heading" class="ie-h2" style="margin-top:18px">Services at this branch</h2>
            </div>
            <a href="<?= e($bookUrl) ?>" class="ie-btn ie-btn--accent">Book at this branch <?= $arrow ?></a>
        </div>
        <?php if ($branch->services): ?>
            <div class="ie-grid ie-grid-3" style="gap:56px 20px">
                <?php foreach ($branch->services as $i => $service): ?>
                    <?= component('components/service-card', ['service' => $service, 'delay' => ($i % 3) * 0.08]) ?>
                <?php endforeach ?>
            </div>
        <?php else: ?>
            <p class="ie-lead">Please contact the branch to ask about available services.</p>
        <?php endif ?>
    </div>
</section>
