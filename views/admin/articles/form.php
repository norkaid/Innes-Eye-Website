<?php $this->layout('layouts/admin', ['title' => $article->exists ? 'Edit article' : 'New article']) ?>
<?php $this->start('breadcrumb') ?><a href="<?= e(route('admin.articles.index')) ?>">Health articles</a><?php $this->stop() ?>
<?php if ($article->exists): ?>
    <?php $this->start('actions') ?><a href="<?= e(route('admin.articles.show', $article->id)) ?>" class="btn-secondary" target="_blank" rel="noopener">Preview</a><?php $this->stop() ?>
<?php endif ?>
<form method="POST" action="<?= e($article->exists ? route('admin.articles.update', $article->id) : route('admin.articles.store')) ?>" enctype="multipart/form-data" class="grid gap-6 xl:grid-cols-3" novalidate>
    <?= csrf_field() ?>
    <?php if ($article->exists): ?><?= method_field('PUT') ?><?php endif ?>
    <div class="card space-y-5 p-6 xl:col-span-2">
        <?= component('components/form/input', ['name' => 'title', 'label' => 'Title', 'required' => true, 'value' => $article->title]) ?>
        <?= component('components/form/input', ['name' => 'slug', 'label' => 'URL slug', 'value' => $article->slug, 'hint' => 'Leave blank to generate from the title.']) ?>
        <?= component('components/form/textarea', ['name' => 'excerpt', 'label' => 'Summary', 'rows' => 2, 'attrs' => 'maxlength="400"', 'value' => $article->excerpt]) ?>
        <?= component('components/form/textarea', ['name' => 'body', 'label' => 'Article body', 'required' => true, 'rows' => 18, 'value' => $article->body, 'class' => 'font-mono',
            'hint' => 'Written in Markdown: ## Heading, **bold**, - bullet list, [link](https://…). Raw HTML is removed for safety.']) ?>
        <?= component('components/admin/image-field', ['current' => $article->featured_image_path, 'label' => 'Featured image', 'folder' => 'articles']) ?>
    </div>
    <div class="space-y-6">
        <div class="card space-y-4 p-6">
            <h2 class="font-semibold">Publishing</h2>
            <?= component('components/alert', ['type' => 'warning', 'title' => 'Approval required', 'slot' => 'Clinical content must be reviewed and approved by the centre before publishing.']) ?>
            <?= component('components/form/select', ['name' => 'status', 'label' => 'Status', 'required' => true, 'options' => App\Enums\ArticleStatus::options(), 'value' => $article->status]) ?>
            <?= component('components/form/input', ['name' => 'published_at', 'type' => 'datetime-local', 'label' => 'Publication date', 'value' => $article->published_at?->format('Y-m-d\TH:i'), 'hint' => 'Leave blank to use the time you publish. A future date schedules the article.']) ?>
            <?= component('components/form/select', ['name' => 'article_category_id', 'label' => 'Category', 'options' => $categories, 'value' => $article->article_category_id, 'placeholder' => 'No category']) ?>
            <?= component('components/form/input', ['name' => 'author_display_name', 'label' => 'Author / reviewer credit', 'value' => $article->author_display_name, 'hint' => 'Shown publicly. Use only with the person\'s approval.']) ?>
        </div>
        <div class="flex gap-3"><button class="btn-primary" type="submit">Save article</button><a href="<?= e(route('admin.articles.index')) ?>" class="btn-secondary">Back</a></div>
    </div>
</form>
