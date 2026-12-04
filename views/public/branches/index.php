<?php
/** Branch list as large image tiles. @var list<App\Models\Branch> $branches */
$this->layout('layouts/public', ['title' => 'Branches', 'description' => 'Find a '.$site->get('business_name').' branch: addresses, opening hours, directions and services.']);
?>
<?= component('components/page-header', [
    'title' => 'Our branches',
    'eyebrow' => 'Find us',
    'intro' => 'Opening hours, contact details, directions and the services available at each branch.',
    'breadcrumbs' => ['Branches' => null],
]) ?>

<section style="padding-bottom:clamp(72px,10vw,140px)">
    <div class="ie-container">
        <?php if ($branches): ?>
            <div class="ie-grid ie-grid-2" style="gap:64px 24px">
                <?php foreach ($branches as $i => $branch): ?>
                    <?= component('components/branch-card', ['branch' => $branch, 'delay' => ($i % 2) * 0.1]) ?>
                <?php endforeach ?>
            </div>
        <?php else: ?>
            <div class="ie-empty">
                <h2 class="ie-h3">Branch details coming soon</h2>
                <p>Please use the <a href="<?= e(route('contact')) ?>">contact form</a> while we confirm branch details.</p>
            </div>
        <?php endif ?>
    </div>
</section>
