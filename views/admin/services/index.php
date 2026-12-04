<?php $this->layout('layouts/admin', ['title' => 'Services']) ?>
<?php $this->start('actions') ?><a href="<?= e(route('admin.services.create')) ?>" class="btn-primary"><?= icon('plus', 'h-4 w-4') ?> New service</a><?php $this->stop() ?>
<nav class="mb-4 flex gap-2 text-sm" aria-label="Service lists">
    <a href="<?= e(route('admin.services.index')) ?>"<?= ! $archived ? ' aria-current="page"' : '' ?> class="rounded-full px-3 py-1 font-semibold no-underline <?= ! $archived ? 'bg-navy text-white' : 'bg-white text-navy' ?>">Current</a>
    <a href="<?= e(route('admin.services.index', ['archived' => 1])) ?>"<?= $archived ? ' aria-current="page"' : '' ?> class="rounded-full px-3 py-1 font-semibold no-underline <?= $archived ? 'bg-navy text-white' : 'bg-white text-navy' ?>">Archived</a>
</nav>
<?php if ($services->isEmpty()): ?>
    <?= component('components/empty-state', ['title' => 'No services', 'icon' => 'eye']) ?>
<?php else: ?>
    <div class="card overflow-x-auto">
        <table class="table-admin">
            <thead><tr><th scope="col">Order</th><th scope="col">Name</th><th scope="col">Branches</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody class="divide-y divide-navy/10 bg-white">
                <?php foreach ($services as $s): ?>
                    <tr>
                        <td><?= e($s->display_order) ?></td>
                        <td><span class="font-semibold text-navy"><?= e($s->name) ?></span><span class="block text-xs">/services/<?= e($s->slug) ?></span></td>
                        <td><?= e($branchCounts[$s->id] ?? 0) ?></td>
                        <td><?= component('components/admin/publish-badge', ['published' => $s->is_published, 'archived' => $s->trashed()]) ?></td>
                        <td class="whitespace-nowrap text-right">
                            <?php if ($s->trashed()): ?>
                                <?= component('components/admin/delete-button', ['action' => route('admin.services.restore', $s->id), 'method' => 'PATCH', 'label' => 'Restore', 'confirm' => 'Restore this service as a draft?', 'class' => 'btn-secondary btn-sm']) ?>
                            <?php else: ?>
                                <?php if ($s->is_published && App\Core\App::router()->has('services.show')): ?><a href="<?= e(route('services.show', $s->slug)) ?>" target="_blank" rel="noopener" class="btn-text text-sm">View</a><?php endif ?>
                                <a href="<?= e(route('admin.services.edit', $s->id)) ?>" class="btn-secondary btn-sm">Edit</a>
                                <?= component('components/admin/delete-button', ['action' => route('admin.services.destroy', $s->id), 'label' => 'Archive', 'confirm' => 'Archive this service? It will be unpublished.']) ?>
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?= $services->links() ?>
<?php endif ?>
