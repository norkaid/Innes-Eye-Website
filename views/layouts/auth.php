<?php /** Sign-in / register / password pages: $this->layout('layouts/auth', ['title' => 'Sign in']); A calm centred panel. */ ?>
<?php $this->layout('layouts/public', ['title' => $title, 'noindex' => true]) ?>
<section class="ie-auth">
    <div class="ie-container">
        <div class="ie-auth__box" data-reveal>
            <p class="ie-eyebrow">Your account</p>
            <h1 class="ie-h2"><?= e($title) ?></h1>
            <div class="ie-auth__body">
                <?= component('components/flash') ?>
                <?= $this->section('content') ?>
            </div>
        </div>
    </div>
</section>
