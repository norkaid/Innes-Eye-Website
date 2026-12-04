<?php $this->layout('layouts/auth', ['title' => 'Create an account']) ?>
<p class="ie-muted">An account lets you view the status of appointment requests you make while signed in. It is optional.</p>
<form method="POST" action="<?= e(route('register')) ?>" class="ie-form" novalidate>
    <?= csrf_field() ?>
    <div class="ie-form-2">
        <?= component('components/form/input', ['name' => 'first_name', 'label' => 'First name', 'required' => true, 'attrs' => 'autocomplete="given-name"']) ?>
        <?= component('components/form/input', ['name' => 'last_name', 'label' => 'Last name', 'required' => true, 'attrs' => 'autocomplete="family-name"']) ?>
    </div>
    <?= component('components/form/input', ['name' => 'email', 'type' => 'email', 'label' => 'Email address', 'required' => true, 'attrs' => 'autocomplete="email"']) ?>
    <?= component('components/form/input', ['name' => 'phone', 'type' => 'tel', 'label' => 'Phone number', 'attrs' => 'autocomplete="tel"']) ?>
    <?= component('components/form/input', ['name' => 'password', 'type' => 'password', 'label' => 'Password', 'required' => true, 'attrs' => 'autocomplete="new-password"', 'hint' => 'At least 10 characters, with upper- and lower-case letters and a number.']) ?>
    <?= component('components/form/input', ['name' => 'password_confirmation', 'type' => 'password', 'label' => 'Confirm password', 'required' => true, 'attrs' => 'autocomplete="new-password"']) ?>
    <div>
        <?= component('components/form/checkbox', ['name' => 'privacy_consent', 'label' => 'I have read the privacy notice and agree to my details being stored for my account.']) ?>
        <?php if (App\Core\App::router()->has('privacy')): ?><p class="ie-small" style="padding-left:28px;margin-top:4px"><a href="<?= e(route('privacy')) ?>">Read the privacy notice</a></p><?php endif ?>
    </div>
    <button class="ie-btn ie-btn--accent ie-btn--lg ie-btn--block" type="submit">Create account</button>
</form>
<p class="ie-small ie-muted ie-auth__foot">Already have an account? <a href="<?= e(route('login')) ?>">Sign in</a></p>
