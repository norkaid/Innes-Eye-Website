<?php
/** One article in a narrow reading column. @var App\Models\HealthArticle $article @var list<App\Models\HealthArticle> $more */
$this->layout('layouts/public', ['title' => $article->title, 'description' => $article->excerpt, 'image' => App\Services\ImageUploader::url($article->featured_image_path)]);
$pic = picture($article->featured_image_path, '', 'exam', (int) $article->id + 2);
$arrow = '<svg class="ie-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
?>
<div class="ie-dark">
<article>
    <header class="ie-pagehead">
        <div class="ie-container ie-narrow">
            <nav aria-label="Breadcrumb">
                <ol class="ie-crumbs">
                    <li><a href="<?= e(route('home')) ?>">Home</a></li>
                    <li><a href="<?= e(route('articles.index')) ?>">Eye health</a></li>
                    <li><span aria-current="page"><?= e($article->title) ?></span></li>
                </ol>
            </nav>
            <?php if ($article->category): ?>
                <a href="<?= e(route('articles.index', ['category' => $article->category->slug])) ?>" class="ie-eyebrow" style="text-decoration:none"><?= e($article->category->name) ?></a>
            <?php else: ?>
                <p class="ie-eyebrow">Eye health</p>
            <?php endif ?>
            <h1 class="ie-h1" style="font-size:clamp(36px,4.4vw,60px)"><?= e($article->title) ?></h1>
            <p class="ie-meta">
                <time datetime="<?= e($article->published_at->toDateString()) ?>">Published <?= e($article->published_at->format('j F Y')) ?></time>
                <?php if ($article->author_display_name): ?><span>By <?= e($article->author_display_name) ?></span><?php endif ?>
                <span><?= (int) $article->readingMinutes() ?> min read</span>
            </p>
        </div>
    </header>

    <div class="ie-container" style="max-width:1120px">
        <figure class="ie-figure ie-figure--wide" data-reveal="fade"><?= img_tag($pic, '', '(min-width: 1120px) 1120px, 100vw', false) ?></figure>
    </div>

    <div class="ie-container ie-narrow ie-section--tight">
        <?php if ($article->excerpt): ?><p class="ie-lead" style="color:var(--ie-ink)"><?= e($article->excerpt) ?></p><?php endif ?>
        <?php /* renderedBody() is safe HTML: App\Core\Markdown escapes raw HTML and drops unsafe links. */ ?>
        <div class="ie-prose" style="margin-top:36px"><?= $article->renderedBody() ?></div>

        <aside class="ie-note" style="margin-top:56px" aria-label="Medical advice">
            <strong style="display:block;color:var(--ie-ink);font-weight:600">This is not medical advice</strong>
            Educational content is not a substitute for a professional eye examination or diagnosis. If you notice sudden changes in your vision, eye pain or injury, seek professional care promptly.
        </aside>
        <div class="ie-row" style="margin-top:32px">
            <a href="<?= e(route('appointments.create')) ?>" class="ie-btn ie-btn--accent">Book Appointment <?= $arrow ?></a>
            <a href="<?= e(route('articles.index')) ?>" class="ie-btn ie-btn--ghost">All articles</a>
        </div>
    </div>
</article>

<?php if ($more): ?>
    <section class="ie-section ie-bg-chalk" aria-labelledby="more-heading">
        <div class="ie-container">
            <div class="ie-head" data-reveal>
                <div>
                    <p class="ie-eyebrow">Keep reading</p>
                    <h2 id="more-heading" class="ie-h2" style="margin-top:18px">More eye-health articles</h2>
                </div>
                <a href="<?= e(route('articles.index')) ?>" class="ie-btn ie-btn--ghost">All articles <?= $arrow ?></a>
            </div>
            <div class="ie-grid ie-grid-3" style="gap:56px 20px">
                <?php foreach ($more as $i => $a): ?>
                    <?= component('components/article-card', ['article' => $a, 'delay' => $i * 0.08]) ?>
                <?php endforeach ?>
            </div>
        </div>
    </section>
<?php endif ?>
</div>
