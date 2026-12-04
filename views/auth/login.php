<?php $this->layout('layouts/auth', ['title' => 'Sign in']) ?>
<form method="POST" action="<?= e(route('login')) ?>" class="ie-form" novalidate>
    <?= csrf_field() ?>
    <?= component('components/form/input', ['name' => 'email', 'type' => 'email', 'label' => 'Email address', 'required' => true, 'attrs' => 'autocomplete="email" autofocus']) ?>
    <?= component('components/form/input', ['name' => 'password', 'type' => 'password', 'label' => 'Password', 'required' => true, 'attrs' => 'autocomplete="current-password"']) ?>
    <div class="ie-row" style="justify-content:space-between">
        <?= component('components/form/checkbox', ['name' => 'remember', 'label' => 'Keep me signed in']) ?>
        <a href="<?= e(route('password.request')) ?>" class="ie-small">Forgot your password?</a>
    </div>
    <button class="ie-btn ie-btn--accent ie-btn--lg ie-btn--block" type="submit">Sign in</button>
</form>
<?php if (config('innes.features.customer_accounts')): ?>
    <p class="ie-small ie-muted ie-auth__foot">New here? <a href="<?= e(route('register')) ?>">Create a customer account</a> to track your appointment requests. An account is not needed to browse or book.</p>
<?php endif ?>
