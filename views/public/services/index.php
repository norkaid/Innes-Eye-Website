<?php
/**
 * Services list: plain heading, a slim search/branch bar and image tiles.
 *
 * @var App\Core\Paginator $services @var list<App\Models\Branch> $branches @var ?App\Models\Branch $branch @var string $q
 */
$this->layout('layouts/public', ['title' => 'Eye-care services', 'description' => 'Explore the eye-care services offered by '.$site->get('business_name').', and request an appointment online.']);
$filtered = $q !== '' || $branch;
?>
<?= component('components/page-header', [
    'title' => 'Eye-care services',
    'eyebrow' => 'Services',
    'intro' => 'Find out what each service involves and which branches offer it, then request an appointment.',
    'breadcrumbs' => ['Services' => null],
]) ?>

<section style="padding-bottom:clamp(72px,10vw,140px)" aria-live="polite">
    <div class="ie-container">
        <form method="GET" action="<?= e(route('services.index')) ?>" class="ie-filterbar" role="search" aria-label="Filter services">
            <div>
                <label for="q" class="ie-sr">Search services</label>
                <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Search services…" class="form-input">
            </div>
            <div>
                <label for="branch" class="ie-sr">Branch</label>
                <select id="branch" name="branch" class="form-input">
                    <option value="">All branches</option>
                    <?php foreach ($branches as $b): ?><option value="<?= e($b->slug) ?>" <?= $branch && $branch->id === $b->id ? 'selected' : '' ?>><?= e($b->name) ?></option><?php endforeach ?>
                </select>
            </div>
            <button class="ie-btn" type="submit"><?= icon('search', 'h-4 w-4') ?> Search</button>
        </form>

        <div class="ie-results">
            <?php if ($filtered): ?>
                <p><strong><?= $services->total() ?></strong> <?= $services->total() === 1 ? 'service' : 'services' ?> found<?php if ($branch): ?> at <strong><?= e($branch->name) ?></strong><?php endif ?><?php if ($q !== ''): ?> matching “<strong><?= e($q) ?></strong>”<?php endif ?>.</p>
                <a href="<?= e(route('services.index')) ?>" class="ie-underline">Clear filters</a>
            <?php else: ?>
                <p><?= $services->total() ?> <?= $services->total() === 1 ? 'service' : 'services' ?></p>
            <?php endif ?>
        </div>

        <?php if (! $services->isEmpty()): ?>
            <div class="ie-grid ie-grid-3" style="gap:56px 20px">
                <?php $i = 0; foreach ($services as $service): ?>
                    <?= component('components/service-card', ['service' => $service, 'heading' => 'h2', 'delay' => ($i++ % 3) * 0.08]) ?>
                <?php endforeach ?>
            </div>
            <div style="margin-top:56px"><?= $services->links() ?></div>
        <?php else: ?>
            <div class="ie-empty">
                <h2 class="ie-h3">No services found</h2>
                <p>Try a different search or <a href="<?= e(route('services.index')) ?>">view all services</a>.</p>
            </div>
        <?php endif ?>
    </div>
</section>
