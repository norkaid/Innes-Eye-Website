<?php
/**
 * Distraction-free layout for step-by-step flows (booking): logo and an exit link only.
 *   $this->layout('layouts/focus', ['title' => 'Book an appointment', 'exitUrl' => route('home')]);
 */
?>
<!DOCTYPE html>
<html lang="en-GH" class="ie no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="theme-color" content="#ffffff">
    <?= component('components/seo', ['title' => $title ?? null, 'description' => $description ?? null, 'noindex' => $noindex ?? false]) ?>
    <link rel="icon" href="<?= e(asset('favicon.ico')) ?>" sizes="48x48">
    <link rel="icon" href="<?= e(asset('favicon.png')) ?>" type="image/png" sizes="192x192">
    <link rel="apple-touch-icon" href="<?= e(asset('apple-touch-icon.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Geist:wght@300;400;500;600&family=Geist+Mono:wght@400&display=swap">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
    <script src="<?= e(asset('js/password-toggle.js')) ?>" defer></script>
    <script src="<?= e(asset('js/site.js')) ?>"></script>
    <script type="module" src="<?= e(asset('js/app.js')) ?>"></script>
</head>
<body class="ie-body">
    <a href="#main" class="ie-skip">Skip to main content</a>
    <?= $this->section('top') ?>
    <main id="main" tabindex="-1" style="outline:none">
        <?= $this->section('content') ?>
    </main>
</body>
</html>
