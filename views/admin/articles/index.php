<?php $this->layout('layouts/admin', ['title' => 'Health articles']) ?>
<?php $this->start('actions') ?><a href="<?= e(route('admin.articles.create')) ?>" class="btn-primary"><?= icon('plus', 'h-4 w-4') ?> New article</a><?php $this->stop() ?>
<div class="grid gap-6 xl:grid-cols-[1fr_300px]">
    <div>
        <nav class="mb-4 flex flex-wrap gap-2 text-sm" aria-label="Article status">
            <?php foreach (['' => 'All', 'draft' => 'Drafts', 'published' => 'Published', 'archived' => 'Archived', 'trashed' => 'Bin'] as $key => $label): ?>
                <a href="<?= e(route('admin.articles.index', array_filter(['status' => $key]))) ?>" class="rounded-full px-3 py-1 font-semibold no-underline <?= $status === $key ? 'bg-navy text-white' : 'bg-white text-navy' ?>"><?= e($label) ?></a>
            <?php endforeach ?>
        </nav>
        <?php if ($articles->isEmpty()): ?>
            <?= component('components/empty-state', ['title' => 'No articles', 'icon' => 'book']) ?>
        <?php else: ?>
            <div class="card overflow-x-auto">
                <table class="table-admin">
                    <thead><tr><th scope="col">Title</th><th scope="col">Category</th><th scope="col">Published</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody class="divide-y divide-navy/10 bg-white">
                        <?php foreach ($articles as $a): ?>
                            <tr>
                                <td class="font-semibold text-navy"><?= e($a->title) ?></td>
                                <td><?= e($a->category?->name ?? '—') ?></td>
                                <td><?= e($a->published_at?->format('j M Y') ?? '—') ?></td>
                                <td><?php if ($a->trashed()): ?><?= component('components/admin/publish-badge', ['published' => false, 'archived' => true]) ?><?php else: ?><?= component('components/status-badge', ['status' => $a->status, 'size' => 'sm']) ?><?php endif ?></td>
                                <td class="whitespace-nowrap text-right">
                                    <?php if ($a->trashed()): ?>
                                        <?= component('components/admin/delete-button', ['action' => route('admin.articles.restore', $a->id), 'method' => 'PATCH', 'label' => 'Restore', 'confirm' => 'Restore as draft?', 'class' => 'btn-secondary btn-sm']) ?>
                                    <?php else: ?>
                                        <a href="<?= e(route('admin.articles.show', $a->id)) ?>" class="btn-text text-sm">Preview</a>
                                        <a href="<?= e(route('admin.articles.edit', $a->id)) ?>" class="btn-secondary btn-sm">Edit</a>
                                        <?= component('components/admin/delete-button', ['action' => route('admin.articles.destroy', $a->id), 'label' => 'Delete', 'confirm' => 'Move this article to the bin?']) ?>
                                    <?php endif ?>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <?= $articles->links() ?>
        <?php endif ?>
    </div>
    <aside class="card h-fit p-6" aria-labelledby="cat-h">
        <h2 id="cat-h" class="font-semibold">Article categories</h2>
        <ul class="mt-3 space-y-2 text-sm">
            <?php if ($categories === []): ?>
                <li>No categories yet.</li>
            <?php endif ?>
            <?php foreach ($categories as $c): ?>
                <li class="flex items-center justify-between gap-2">
                    <span><?= e($c->name) ?> <span class="text-xs">(<?= e($counts[$c->id] ?? 0) ?>)</span></span>
                    <?= component('components/admin/delete-button', ['action' => route('admin.article-categories.destroy', $c->id), 'label' => 'Remove', 'confirm' => 'Delete this category? Articles will keep existing without a category.', 'class' => 'text-xs font-semibold text-red-700 underline']) ?>
                </li>
            <?php endforeach ?>
        </ul>
        <form method="POST" action="<?= e(route('admin.article-categories.store')) ?>" class="mt-4 space-y-3">
            <?= csrf_field() ?>
            <?= component('components/form/input', ['name' => 'name', 'label' => 'New category', 'required' => true]) ?>
            <button class="btn-navy btn-sm" type="submit">Add category</button>
        </form>
    </aside>
</div>
