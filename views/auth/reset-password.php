<?php $this->layout('layouts/auth', ['title' => 'Choose a new password']) ?>
<form method="POST" action="<?= e(route('password.update')) ?>" class="ie-form" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <?= component('components/form/input', ['name' => 'email', 'type' => 'email', 'label' => 'Email address', 'required' => true, 'attrs' => 'autocomplete="email"', 'value' => $email]) ?>
    <?= component('components/form/input', ['name' => 'password', 'type' => 'password', 'label' => 'New password', 'required' => true, 'attrs' => 'autocomplete="new-password"', 'hint' => 'At least 10 characters, with upper- and lower-case letters and a number.']) ?>
    <?= component('components/form/input', ['name' => 'password_confirmation', 'type' => 'password', 'label' => 'Confirm new password', 'required' => true, 'attrs' => 'autocomplete="new-password"']) ?>
    <button class="ie-btn ie-btn--accent ie-btn--lg ie-btn--block" type="submit">Reset password</button>
</form>
