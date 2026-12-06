<?php
/**
 * Public page layout. A page sets it with:
 *   $this->layout('layouts/public', ['title' => '...', 'description' => '...', 'image' => $url, 'noindex' => false,
 *                                    'overHero' => true,   // transparent header over a full-screen hero
 *                                    'pad' => true]);      // add top space for the fixed header (pages without ie-pagehead)
 * Optional section "head" for extra tags.
 */
?>
<!DOCTYPE html>
<html lang="en-GH" class="ie no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="theme-color" content="#111417">
    <?= component('components/seo', ['title' => $title ?? null, 'description' => $description ?? null, 'image' => $image ?? null, 'noindex' => $noindex ?? false, 'canonical' => $canonical ?? null]) ?>
    <link rel="icon" href="<?= e(asset('favicon.ico')) ?>" sizes="48x48">
    <link rel="icon" href="<?= e(asset('favicon.png')) ?>" type="image/png" sizes="192x192">
    <link rel="apple-touch-icon" href="<?= e(asset('apple-touch-icon.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Geist:wght@300;400;500;600&family=Geist+Mono:wght@400&family=Instrument+Serif&display=swap">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
    <script src="<?= e(asset('js/password-toggle.js')) ?>" defer></script>
    <script src="<?= e(asset('js/site.js')) ?>"></script>
    <script type="module" src="<?= e(asset('js/app.js')) ?>"></script>
    <?= $this->section('head') ?>
</head>
<body class="ie-body">
    <a href="#main" class="ie-skip">Skip to main content</a>
    <?= component('components/site-header', ['overHero' => $overHero ?? false]) ?>
    <main id="main" tabindex="-1" class="ie-main<?= ! empty($pad) ? ' ie-main--pad' : '' ?>" style="outline:none">
        <?= $this->section('content') ?>
    </main>
    <?= component('components/site-footer') ?>
</body>
</html>
