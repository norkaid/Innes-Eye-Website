<?php
/**
 * Articles: category chips and image tiles.
 *
 * @var App\Core\Paginator $articles @var list<App\Models\ArticleCategory> $categories @var ?App\Models\ArticleCategory $category
 */
$this->layout('layouts/public', ['title' => 'Eye-health resources', 'description' => 'Eye-care tips and information from '.$site->get('business_name').'.']);
?>
<div class="ie-dark">
<?= component('components/page-header', [
    'title' => 'Eye-health resources',
    'eyebrow' => 'Learn',
    'intro' => 'Practical information to help you look after your eyes. This content is general guidance and is not a substitute for a professional examination or diagnosis.',
    'breadcrumbs' => ['Eye health' => null],
]) ?>

<section style="padding-bottom:clamp(72px,10vw,140px)">
    <div class="ie-container">
        <?php if ($categories): ?>
            <nav aria-label="Article categories" style="padding:16px 0;border-top:1px solid var(--ie-line);border-bottom:1px solid var(--ie-line);margin-bottom:48px">
                <ul class="ie-chips">
                    <li><a href="<?= e(route('articles.index')) ?>" <?= ! $category ? 'aria-current="true"' : '' ?>>All</a></li>
                    <?php foreach ($categories as $c): $current = $category && $category->id === $c->id; ?>
                        <li><a href="<?= e(route('articles.index', ['category' => $c->slug])) ?>" <?= $current ? 'aria-current="true"' : '' ?>><?= e($c->name) ?></a></li>
                    <?php endforeach ?>
                </ul>
            </nav>
        <?php endif ?>

        <?php if (! $articles->isEmpty()): ?>
            <div class="ie-grid ie-grid-3" style="gap:56px 20px">
                <?php $i = 0; foreach ($articles as $article): ?>
                    <?= component('components/article-card', ['article' => $article, 'heading' => 'h2', 'delay' => ($i++ % 3) * 0.08]) ?>
                <?php endforeach ?>
            </div>
            <div style="margin-top:56px"><?= $articles->links() ?></div>
        <?php else: ?>
            <div class="ie-empty">
                <h2 class="ie-h3">No articles yet</h2>
                <p>Articles will be published once reviewed and approved by the centre.</p>
            </div>
        <?php endif ?>
    </div>
</section>
</div>
