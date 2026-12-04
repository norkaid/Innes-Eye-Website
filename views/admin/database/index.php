<?php $this->layout('layouts/admin', ['title' => 'Database']) ?>
<?= component('components/alert', ['type' => 'info', 'class' => 'mb-6', 'slot' =>
    'Read-only view of the website\'s database ('.e($driver).' · '.e($database).'). Nothing can be changed here; use the other admin pages to edit content.
    Password hashes, login tokens and session data are never shown. Rows may contain personal data: look only at what your work needs.']) ?>
<div class="card overflow-x-auto">
    <table class="table-admin">
        <thead><tr><th scope="col">Table</th><th scope="col">Database name</th><th scope="col" class="text-right">Rows</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
        <tbody class="divide-y divide-navy/10 bg-white">
            <?php foreach ($tables as $t): ?>
                <tr>
                    <td class="font-semibold text-navy"><?= e($t['label']) ?></td>
                    <td><code class="text-xs"><?= e($t['name']) ?></code></td>
                    <td class="text-right tabular-nums"><?= e(number_format($t['rows'])) ?></td>
                    <td class="text-right"><a href="<?= e(route('admin.database.show', $t['name'])) ?>" class="btn-secondary btn-sm">Browse</a></td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</div>
