<?php $this->layout('layouts/auth', ['title' => 'Reset your password']) ?>
<p class="ie-muted">Enter your email address and, if an account exists, we will send you a link to choose a new password.</p>
<form method="POST" action="<?= e(route('password.email')) ?>" class="ie-form" novalidate>
    <?= csrf_field() ?>
    <?= component('components/form/input', ['name' => 'email', 'type' => 'email', 'label' => 'Email address', 'required' => true, 'attrs' => 'autocomplete="email"']) ?>
    <button class="ie-btn ie-btn--accent ie-btn--lg ie-btn--block" type="submit">Email reset link</button>
</form>
<p class="ie-small ie-auth__foot"><a href="<?= e(route('login')) ?>">Back to sign in</a></p>
