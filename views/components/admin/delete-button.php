<?php /** Data: $action (URL), $label ('Delete'), $confirm ('Are you sure?'), $method ('DELETE'), $class ('btn-danger btn-sm'). */ ?>
<form method="POST" action="<?= e($action) ?>" class="inline" x-data @submit="if (!confirm(<?= e(json_encode($confirm ?? 'Are you sure?')) ?>)) $event.preventDefault()">
    <?= csrf_field() ?><?= method_field($method ?? 'DELETE') ?>
    <button type="submit" class="<?= e($class ?? 'btn-danger btn-sm') ?>"><?= e($label ?? 'Delete') ?></button>
</form>
