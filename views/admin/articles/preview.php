<?php $this->layout('layouts/admin', ['title' => 'Preview: '.$article->title]) ?>
<?php $this->start('breadcrumb') ?><a href="<?= e(route('admin.articles.index')) ?>">Health articles</a><?php $this->stop() ?>
<?php $this->start('actions') ?><a href="<?= e(route('admin.articles.edit', $article->id)) ?>" class="btn-secondary">Edit</a><?php $this->stop() ?>
<?= component('components/alert', ['type' => 'info', 'title' => 'Staff preview', 'slot' => 'Status: '.e($article->status instanceof App\Enums\ArticleStatus ? $article->status->label() : $article->status).'. Drafts are only visible to authorised staff.']) ?>
<article class="card mt-6 max-w-3xl p-8">
    <p class="text-sm font-semibold uppercase tracking-wider text-teal-700"><?= e($article->category?->name ?? 'Eye health') ?></p>
    <h2 class="mt-1 font-display text-3xl font-bold"><?= e($article->title) ?></h2>
    <?php if ($article->excerpt): ?><p class="mt-4 text-lg text-navy"><?= e($article->excerpt) ?></p><?php endif ?>
    <div class="prose-content mt-6"><?= $article->renderedBody() ?></div>
</article>
