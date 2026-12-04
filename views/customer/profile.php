<?php $this->layout('layouts/account', ['title' => 'Profile & password']) ?>
<form method="POST" action="<?= e(route('account.profile.update')) ?>" class="ie-panel ie-form" novalidate>
    <?= csrf_field() ?><?= method_field('PATCH') ?>
    <h2 class="ie-h4">Contact details</h2>
    <div class="ie-form-2">
        <?= component('components/form/input', ['name' => 'first_name', 'label' => 'First name', 'required' => true, 'value' => $user->first_name, 'attrs' => 'autocomplete="given-name"']) ?>
        <?= component('components/form/input', ['name' => 'last_name', 'label' => 'Last name', 'required' => true, 'value' => $user->last_name, 'attrs' => 'autocomplete="family-name"']) ?>
    </div>
    <div class="ie-form-2">
        <?= component('components/form/input', ['name' => 'email', 'type' => 'email', 'label' => 'Email address', 'required' => true, 'value' => $user->email, 'attrs' => 'autocomplete="email"']) ?>
        <?= component('components/form/input', ['name' => 'phone', 'type' => 'tel', 'label' => 'Phone number', 'value' => $user->phone, 'attrs' => 'autocomplete="tel"']) ?>
    </div>
    <fieldset class="ie-form" style="border:0;padding:0;margin:0;gap:12px">
        <legend class="form-label" style="margin-bottom:4px">How should we contact you?</legend>
        <p class="ie-small ie-muted">Updates about your appointments and orders always appear on your <a href="<?= e(route('account.notifications')) ?>">Notifications</a> page. We can also send them:</p>
        <?= component('components/form/checkbox', ['name' => 'notify_email', 'label' => 'By email', 'checked' => (bool) $user->notify_email]) ?>
        <?= component('components/form/checkbox', ['name' => 'notify_sms', 'label' => 'By SMS (text message) to my phone number', 'checked' => (bool) $user->notify_sms]) ?>
    </fieldset>
    <div><button class="ie-btn ie-btn--accent" type="submit">Save details</button></div>
</form>
<form method="POST" action="<?= e(route('account.password')) ?>" class="ie-panel ie-form" novalidate>
    <?= csrf_field() ?><?= method_field('PUT') ?>
    <h2 class="ie-h4">Change password</h2>
    <?= component('components/form/input', ['name' => 'current_password', 'type' => 'password', 'label' => 'Current password', 'required' => true, 'attrs' => 'autocomplete="current-password"']) ?>
    <div class="ie-form-2">
        <?= component('components/form/input', ['name' => 'password', 'type' => 'password', 'label' => 'New password', 'required' => true, 'attrs' => 'autocomplete="new-password"']) ?>
        <?= component('components/form/input', ['name' => 'password_confirmation', 'type' => 'password', 'label' => 'Confirm new password', 'required' => true, 'attrs' => 'autocomplete="new-password"']) ?>
    </div>
    <div><button class="ie-btn" type="submit">Change password</button></div>
</form>
