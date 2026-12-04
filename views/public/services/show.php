<?php
/**
 * One service: picture beside the description, preparation notes, the branches that offer it and a booking link.
 *
 * @var App\Models\Service $service @var list<App\Models\Service> $related
 */
$this->layout('layouts/public', ['title' => $service->name, 'description' => $service->short_description, 'image' => App\Services\ImageUploader::url($service->image_path)]);
$pic = picture($service->image_path, $service->name, 'exam', (int) $service->id);
$arrow = '<svg class="ie-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
$bookUrl = route('appointments.create', ['service' => $service->slug]);
?>
<?php ob_start() ?>
    <div class="ie-row" style="margin-top:36px">
        <a href="<?= e($bookUrl) ?>" class="ie-btn ie-btn--accent ie-btn--lg">Book this service <?= $arrow ?></a>
        <a href="<?= e(route('services.index')) ?>" class="ie-btn ie-btn--ghost ie-btn--lg">All services</a>
    </div>
<?php $actions = ob_get_clean() ?>
<?= component('components/page-header', [
    'title' => $service->name,
    'eyebrow' => 'Service',
    'intro' => $service->short_description,
    'breadcrumbs' => ['Services' => route('services.index'), $service->name => null],
    'slot' => $actions,
]) ?>

<section class="ie-section--tight" style="padding-top:0">
    <div class="ie-container ie-split">
        <figure class="ie-figure ie-sticky" data-reveal="fade"><?= img_tag($pic, '', '(min-width: 1024px) 50vw, 100vw', false) ?></figure>
        <div data-reveal>
            <p class="ie-eyebrow">What to expect</p>
            <h2 class="ie-h2" style="margin-top:18px">What the service involves</h2>
            <div class="ie-prose" style="margin-top:28px"><p><?= nl2br(e($service->description ?: 'Further details will be added once confirmed by the centre.')) ?></p></div>

            <?php if ($service->preparation): ?>
                <h2 class="ie-h3" style="margin-top:56px">How to prepare</h2>
                <div class="ie-note" style="margin-top:18px;font-size:15.5px"><?= nl2br(e($service->preparation)) ?></div>
            <?php endif ?>

            <p class="ie-small ie-muted" style="margin-top:40px;max-width:60ch" role="note">This information is general guidance. It is not a substitute for a professional examination or diagnosis.</p>
        </div>
    </div>
</section>

<section class="ie-section ie-bg-chalk" aria-labelledby="branches-heading">
    <div class="ie-container ie-split">
        <div data-reveal>
            <p class="ie-eyebrow">Where</p>
            <h2 id="branches-heading" class="ie-h2" style="margin-top:18px">Available at</h2>
            <p class="ie-lead" style="margin-top:20px">Choose a branch to book <?= e($service->name) ?> there, or let us suggest the earliest time.</p>
            <a href="<?= e($bookUrl) ?>" class="ie-btn ie-btn--accent" style="margin-top:28px">Book this service <?= $arrow ?></a>
        </div>
        <div data-reveal style="--d:.1s">
            <?php if ($service->branches): ?>
                <table class="ie-rows">
                    <caption class="ie-sr">Branches offering <?= e($service->name) ?></caption>
                    <tbody>
                        <?php foreach ($service->branches as $b): ?>
                            <tr>
                                <th scope="row" style="color:var(--ie-ink);width:auto"><a href="<?= e(route('branches.show', $b->slug)) ?>" style="text-decoration:none"><?= e($b->name) ?></a><?php if ($b->city): ?><span class="ie-muted ie-small" style="display:block"><?= e($b->city) ?></span><?php endif ?></th>
                                <td class="ie-right"><a href="<?= e(route('appointments.create', ['service' => $service->slug, 'branch' => $b->slug])) ?>" class="ie-link"><span>Book<span class="ie-sr"> at <?= e($b->name) ?></span></span> <?= $arrow ?></a></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="ie-lead">Please contact us to check which branches offer this service.</p>
            <?php endif ?>
        </div>
    </div>
</section>

<?php if ($related): ?>
    <section class="ie-section" aria-labelledby="related-heading">
        <div class="ie-container">
            <div class="ie-head" data-reveal>
                <div>
                    <p class="ie-eyebrow">More services</p>
                    <h2 id="related-heading" class="ie-h2" style="margin-top:18px">Other services</h2>
                </div>
                <a href="<?= e(route('services.index')) ?>" class="ie-btn ie-btn--ghost">All services <?= $arrow ?></a>
            </div>
            <div class="ie-grid ie-grid-3" style="gap:56px 20px">
                <?php foreach (array_slice($related, 0, 3) as $i => $r): ?>
                    <?= component('components/service-card', ['service' => $r, 'delay' => $i * 0.08]) ?>
                <?php endforeach ?>
            </div>
        </div>
    </section>
<?php endif ?>
