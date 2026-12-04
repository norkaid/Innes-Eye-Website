<?php
$this->layout('layouts/admin', ['title' => 'Staff & roles']);
$me = auth_user();
$labels = config('innes.permissions');
?>
<?php $this->start('actions') ?><a href="<?= e(route('admin.staff.create')) ?>" class="btn-primary"><?= icon('plus', 'h-4 w-4') ?> New staff account</a><?php $this->stop() ?>
<div class="card overflow-x-auto">
    <table class="table-admin">
        <thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Roles</th><th scope="col">Last sign-in</th><th scope="col">Account</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
        <tbody class="divide-y divide-navy/10 bg-white">
            <?php foreach ($staff as $m): $isMe = $me && $m->id === $me->id; ?>
                <tr>
                    <td class="font-semibold text-navy"><?= e($m->name) ?><?php if ($isMe): ?> <span class="text-xs font-normal">(you)</span><?php endif ?></td>
                    <td><?= e($m->email) ?></td>
                    <td><?= e($m->roleNames() ?: '—') ?></td>
                    <td><?= e($m->last_login_at?->format('j M Y, H:i') ?? 'Never') ?></td>
                    <td><?= $m->is_active ? 'Active' : 'Deactivated' ?></td>
                    <td class="whitespace-nowrap text-right">
                        <a href="<?= e(route('admin.staff.edit', $m->id)) ?>" class="btn-secondary btn-sm">Edit</a>
                        <?php if (! $isMe): ?>
                            <?= component('components/admin/delete-button', [
                                'action' => route('admin.staff.toggle', $m->id),
                                'method' => 'PATCH',
                                'label' => $m->is_active ? 'Deactivate' : 'Reactivate',
                                'confirm' => $m->is_active ? 'Deactivate this staff account?' : 'Reactivate this staff account?',
                                'class' => $m->is_active ? 'btn-danger btn-sm' : 'btn-primary btn-sm',
                            ]) ?>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</div>
<?= $staff->links() ?>
<section class="mt-8" aria-labelledby="roles-h">
    <h2 id="roles-h" class="text-lg font-semibold">Roles</h2>
    <div class="mt-4 grid gap-4 md:grid-cols-2">
        <?php foreach ($roles as $r): $perms = $r->permissions(); ?>
            <div class="card p-5">
                <h3 class="font-semibold"><?= e($r->name) ?></h3>
                <p class="mt-1 text-sm"><?= e($r->description) ?></p>
                <ul class="mt-3 flex flex-wrap gap-1">
                    <?php foreach (in_array('*', $perms, true) ? ['All permissions'] : array_map(fn ($p) => $labels[$p] ?? $p, $perms) as $p): ?>
                        <li class="rounded bg-navy-50 px-2 py-0.5 text-xs text-navy"><?= e($p) ?></li>
                    <?php endforeach ?>
                </ul>
            </div>
        <?php endforeach ?>
    </div>
</section>
