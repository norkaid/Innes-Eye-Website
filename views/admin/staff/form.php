<?php
$this->layout('layouts/admin', ['title' => $member->exists ? 'Edit staff account' : 'New staff account']);
$me = auth_user();
$isSelf = $member->exists && $me && $member->id === $me->id;
?>
<?php $this->start('breadcrumb') ?><a href="<?= e(route('admin.staff.index')) ?>">Staff &amp; roles</a><?php $this->stop() ?>
<form method="POST" action="<?= e($member->exists ? route('admin.staff.update', $member->id) : route('admin.staff.store')) ?>" class="grid gap-6 xl:grid-cols-3" novalidate>
    <?= csrf_field() ?>
    <?php if ($member->exists): ?><?= method_field('PUT') ?><?php endif ?>
    <div class="card space-y-5 p-6 xl:col-span-2">
        <div class="grid gap-5 sm:grid-cols-2">
            <?= component('components/form/input', ['name' => 'first_name', 'label' => 'First name', 'required' => true, 'value' => $member->first_name]) ?>
            <?= component('components/form/input', ['name' => 'last_name', 'label' => 'Last name', 'required' => true, 'value' => $member->last_name]) ?>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <?= component('components/form/input', ['name' => 'email', 'type' => 'email', 'label' => 'Email (sign-in)', 'required' => true, 'value' => $member->email]) ?>
            <?= component('components/form/input', ['name' => 'phone', 'type' => 'tel', 'label' => 'Phone', 'value' => $member->phone]) ?>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <?= component('components/form/input', ['name' => 'password', 'type' => 'password', 'label' => $member->exists ? 'New password' : 'Initial password', 'required' => ! $member->exists, 'attrs' => 'autocomplete="new-password"', 'hint' => $member->exists ? 'Leave blank to keep the current password.' : 'Share securely; ask them to change it after signing in.']) ?>
            <?= component('components/form/input', ['name' => 'password_confirmation', 'type' => 'password', 'label' => 'Confirm password', 'required' => ! $member->exists, 'attrs' => 'autocomplete="new-password"']) ?>
        </div>
    </div>
    <div class="space-y-6">
        <fieldset class="card space-y-3 p-6">
            <legend class="sr-only">Roles</legend>
            <h2 class="font-semibold" aria-hidden="true">Roles</h2>
            <?php if ($isSelf): ?>
                <p class="text-sm">You cannot change your own roles. Current: <strong><?= e($member->roleNames()) ?></strong></p>
            <?php else: ?>
                <p class="text-sm">You can only assign roles whose permissions you hold yourself.</p>
                <?php foreach ($roles as $r): ?>
                    <?= component('components/form/checkbox', ['name' => 'roles[]', 'value' => (string) $r->id, 'label' => $r->name, 'hint' => $r->description, 'checked' => in_array((int) $r->id, $selected, true)]) ?>
                <?php endforeach ?>
                <?php // The checkboxes show an error for "roles" itself; show the first "roles.*" error once.
                $roleItemError = null;
                foreach (errors() as $field => $messages) {
                    if (str_starts_with((string) $field, 'roles.')) {
                        $roleItemError = $messages[0];
                        break;
                    }
                } ?>
                <?php if ($roleItemError): ?><p class="form-error"><?= e($roleItemError) ?></p><?php endif ?>
            <?php endif ?>
        </fieldset>
        <div class="flex gap-3"><button class="btn-primary" type="submit">Save</button><a href="<?= e(route('admin.staff.index')) ?>" class="btn-secondary">Cancel</a></div>
    </div>
</form>
