<?php
/** Image tile for an article. Data: $article (App\Models\HealthArticle), $heading ('h3'), $delay (seconds, for data-reveal). */
$heading ??= 'h3';
$pic = picture($article->featured_image_path, $article->title, 'exam', (int) $article->id + 2);
?>
<a href="<?= e(route('articles.show', $article->slug)) ?>" class="ie-tile" data-reveal style="--d:<?= e((string) ($delay ?? 0)) ?>s">
    <div class="ie-tile__img">
        <span class="ie-tile__tags"><span class="ie-tag"><?= e($article->category?->name ?? 'Eye health') ?></span><span class="ie-tag ie-tag--dark"><?= (int) $article->readingMinutes() ?> min</span></span>
        <?= img_tag($pic, '', '(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw') ?>
    </div>
    <<?= $heading ?> class="ie-h3 ie-tile__title"><?= e($article->title) ?></<?= $heading ?>>
    <?php if ($article->excerpt): ?><p class="ie-tile__text"><?= e(App\Core\Str::limit($article->excerpt, 150)) ?></p><?php endif ?>
    <?php if ($article->published_at): ?><p class="ie-num" style="margin-top:12px"><time datetime="<?= e($article->published_at->toDateString()) ?>"><?= e($article->published_at->format('j M Y')) ?></time></p><?php endif ?>
</a>
