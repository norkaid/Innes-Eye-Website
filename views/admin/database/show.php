<?php
use App\Core\Str;

$this->layout('layouts/admin', ['title' => $label]);
?>
<?php $this->start('breadcrumb') ?><a href="<?= e(route('admin.database.index')) ?>">Database</a><?php $this->stop() ?>
<p class="mb-4 text-sm">
    Table <code><?= e($table) ?></code> · <?= e(number_format($rows->total())) ?> <?= $rows->total() === 1 ? 'row' : 'rows' ?> · newest first · read-only.
    <?php if ($hidden): ?> Hidden for security: <?= e(implode(', ', $hidden)) ?>. <?php endif ?>
</p>
<?php if ($rows->isEmpty()): ?>
    <?= component('components/empty-state', ['title' => 'This table is empty', 'icon' => 'list']) ?>
<?php else: ?>
    <div class="card overflow-x-auto">
        <table class="table-admin text-xs">
            <thead><tr><?php foreach ($columns as $col): ?><th scope="col" class="whitespace-nowrap"><?= e($col) ?></th><?php endforeach ?></tr></thead>
            <tbody class="divide-y divide-navy/10 bg-white">
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php foreach ($columns as $col): $value = $row->{$col} ?? null; ?>
                            <td class="max-w-xs align-top">
                                <?php if ($value === null): ?>
                                    <span class="text-slate/60">NULL</span>
                                <?php elseif (in_array($col, $binary, true)): ?>
                                    <span class="text-slate">[image file, <?= e(number_format((int) $value / 1024, 1)) ?> KB]</span>
                                <?php else: ?>
                                    <span class="block truncate" title="<?= e(Str::limit((string) $value, 500)) ?>"><?= e(Str::limit((string) $value, 80)) ?></span>
                                <?php endif ?>
                            </td>
                        <?php endforeach ?>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <div class="mt-6"><?= $rows->links() ?></div>
<?php endif ?>
