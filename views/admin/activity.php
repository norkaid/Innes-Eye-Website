<?php $this->layout('layouts/admin', ['title' => 'Activity log']) ?>
<p class="mb-4 text-sm">Administrative changes recorded by the system. Passwords, notes and message contents are never logged.</p>
<?php if ($logs->isEmpty()): ?>
    <?= component('components/empty-state', ['title' => 'No activity yet', 'icon' => 'activity']) ?>
<?php else: ?>
    <div class="card overflow-x-auto">
        <table class="table-admin">
            <thead><tr><th scope="col">When</th><th scope="col">Who</th><th scope="col">Action</th><th scope="col">Record</th><th scope="col">Details</th></tr></thead>
            <tbody class="divide-y divide-navy/10 bg-white">
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td class="whitespace-nowrap"><?= e($log->created_at?->format('j M Y, H:i')) ?></td>
                        <td><?= e($log->user?->name ?? 'System') ?></td>
                        <td class="font-semibold text-navy"><?= e($log->action) ?></td>
                        <td><?= e($log->entity_type) ?><?= e($log->entity_id ? ' #'.$log->entity_id : '') ?></td>
                        <td class="text-xs"><?php if ($log->metadata): ?><code class="break-all"><?= e(json_encode($log->metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?></code><?php endif ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?= $logs->links() ?>
<?php endif ?>
