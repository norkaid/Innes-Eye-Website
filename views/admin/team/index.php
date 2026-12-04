<?php $this->layout('layouts/admin', ['title' => 'Team profiles']) ?>
<?php $this->start('actions') ?><a href="<?= e(route('admin.team.create')) ?>" class="btn-primary"><?= icon('plus', 'h-4 w-4') ?> New profile</a><?php $this->stop() ?>
<?= component('components/alert', ['type' => 'info', 'class' => 'mb-6', 'slot' => 'Profiles appear on the About page when published. Publish a profile only with the person\'s consent, and list only qualifications the centre has verified.']) ?>
<?php if ($members === []): ?>
    <?= component('components/empty-state', ['title' => 'No team profiles yet', 'icon' => 'users', 'slot' => 'Add practitioners and staff to show them on the About page.']) ?>
<?php else: ?>
    <div class="card overflow-x-auto">
        <table class="table-admin">
            <thead><tr><th scope="col">Order</th><th scope="col">Name</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody class="divide-y divide-navy/10 bg-white">
                <?php foreach ($members as $m): ?>
                    <tr>
                        <td><?= e($m->display_order) ?></td>
                        <td class="flex items-center gap-3">
                            <?php if ($m->image_path): ?><img src="<?= e(App\Services\ImageUploader::url($m->image_path)) ?>" alt="" class="h-10 w-10 rounded-full object-cover"><?php endif ?>
                            <span class="font-semibold text-navy"><?= e($m->name) ?></span>
                        </td>
                        <td><?= e($m->job_title) ?></td>
                        <td><?= component('components/admin/publish-badge', ['published' => $m->is_published]) ?></td>
                        <td class="whitespace-nowrap text-right">
                            <a href="<?= e(route('admin.team.edit', $m->id)) ?>" class="btn-secondary btn-sm">Edit</a>
                            <?= component('components/admin/delete-button', ['action' => route('admin.team.destroy', $m->id), 'confirm' => 'Delete this profile permanently?']) ?>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
<?php endif ?>
