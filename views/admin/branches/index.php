<?php $this->layout('layouts/admin', ['title' => 'Branches']) ?>
<?php $this->start('actions') ?><a href="<?= e(route('admin.branches.create')) ?>" class="btn-primary"><?= icon('plus', 'h-4 w-4') ?> New branch</a><?php $this->stop() ?>
<nav class="mb-4 flex gap-2 text-sm" aria-label="Branch lists">
    <a href="<?= e(route('admin.branches.index')) ?>" class="rounded-full px-3 py-1 font-semibold no-underline <?= ! $archived ? 'bg-navy text-white' : 'bg-white text-navy' ?>">Current</a>
    <a href="<?= e(route('admin.branches.index', ['archived' => 1])) ?>" class="rounded-full px-3 py-1 font-semibold no-underline <?= $archived ? 'bg-navy text-white' : 'bg-white text-navy' ?>">Archived</a>
</nav>
<?php if ($branches === []): ?>
    <?= component('components/empty-state', ['title' => 'No branches', 'icon' => 'building']) ?>
<?php else: ?>
    <div class="card overflow-x-auto">
        <table class="table-admin">
            <thead><tr><th scope="col">Branch</th><th scope="col">Phone</th><th scope="col">Services</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody class="divide-y divide-navy/10 bg-white">
                <?php foreach ($branches as $b): ?>
                    <tr>
                        <td><span class="font-semibold text-navy"><?= e($b->name) ?></span><span class="block text-xs"><?= e($b->city) ?></span></td>
                        <td><?= e($b->phone ?: '—') ?></td>
                        <td><?= e($serviceCounts[$b->id] ?? 0) ?></td>
                        <td><?= component('components/admin/publish-badge', ['published' => $b->is_active, 'archived' => $b->trashed()]) ?></td>
                        <td class="whitespace-nowrap text-right">
                            <?php if ($b->trashed()): ?>
                                <?= component('components/admin/delete-button', ['action' => route('admin.branches.restore', $b->id), 'method' => 'PATCH', 'label' => 'Restore', 'confirm' => 'Restore this branch (inactive)?', 'class' => 'btn-secondary btn-sm']) ?>
                            <?php else: ?>
                                <a href="<?= e(route('admin.branches.edit', $b->id)) ?>" class="btn-secondary btn-sm">Edit</a>
                                <?= component('components/admin/delete-button', ['action' => route('admin.branches.destroy', $b->id), 'label' => 'Archive', 'confirm' => 'Archive this branch? It will disappear from the website and booking form.']) ?>
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
<?php endif ?>
