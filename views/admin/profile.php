<?php $this->layout('layouts/admin', ['title' => 'Change my password']) ?>
<form method="POST" action="<?= e(route('admin.profile.update')) ?>" class="card max-w-xl space-y-5 p-6" novalidate>
    <?= csrf_field() ?><?= method_field('PUT') ?>
    <?= component('components/form/input', ['name' => 'current_password', 'type' => 'password', 'label' => 'Current password', 'required' => true, 'attrs' => 'autocomplete="current-password"']) ?>
    <?= component('components/form/input', ['name' => 'password', 'type' => 'password', 'label' => 'New password', 'required' => true, 'attrs' => 'autocomplete="new-password"', 'hint' => 'At least 10 characters, with upper- and lower-case letters and a number.']) ?>
    <?= component('components/form/input', ['name' => 'password_confirmation', 'type' => 'password', 'label' => 'Confirm new password', 'required' => true, 'attrs' => 'autocomplete="new-password"']) ?>
    <button class="btn-primary" type="submit">Change password</button>
</form>
