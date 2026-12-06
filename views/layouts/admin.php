<?php
/**
 * Admin layout: $this->layout('layouts/admin', ['title' => 'Appointments']);
 * Optional sections: "actions" (buttons beside the title), "breadcrumb" (small line above the title).
 */
$user = auth_user();
$groups = [
    'Overview' => [
        ['admin.dashboard', 'Dashboard', 'home', 'dashboard.view', 'admin.dashboard'],
    ],
    'Front desk' => [
        ['admin.appointments.index', 'Appointments', 'calendar', 'appointments.view', 'admin.appointments.*'],
        ['admin.enquiries.index', 'Enquiries', 'inbox', 'enquiries.view', 'admin.enquiries.*'],
        ['admin.orders.index', 'Orders', 'cart', 'orders.view', 'admin.orders.*'],
        ['admin.payments.index', 'Payments', 'card', 'payments.view', 'admin.payments.*'],
        ['admin.customers.index', 'Customers', 'users', 'customers.view', 'admin.customers.*'],
    ],
    'Website content' => [
        ['admin.services.index', 'Services', 'eye', 'services.manage', 'admin.services.*'],
        ['admin.products.index', 'Products', 'glasses', 'products.manage', 'admin.products.*'],
        ['admin.categories.index', 'Product categories', 'tag', 'products.manage', 'admin.categories.*'],
        ['admin.branches.index', 'Branches', 'building', 'branches.manage', 'admin.branches.*'],
        ['admin.articles.index', 'Health articles', 'book', 'articles.manage', 'admin.articles.*'],
        ['admin.team.index', 'Team profiles', 'user', 'team.manage', 'admin.team.*'],
        ['admin.media.index', 'Media library', 'image', 'media.manage', 'admin.media.*'],
    ],
    'Administration' => [
        ['admin.reports.index', 'Reports', 'chart', 'reports.view', 'admin.reports.*'],
        ['admin.staff.index', 'Staff & roles', 'shield', 'staff.manage', 'admin.staff.*'],
        ['admin.settings.edit', 'Settings', 'cog', 'settings.access', 'admin.settings.*'],
        ['admin.activity', 'Activity log', 'activity', 'audit.view', 'admin.activity'],
        ['admin.database.index', 'Database', 'database', 'database.view', 'admin.database.*'],
        ['admin.content-transfer.index', 'Content transfer', 'external', 'content.transfer', 'admin.content-transfer.*'],
    ],
];
$router = App\Core\App::router();
?>
<!DOCTYPE html>
<html lang="en-GH" class="h-full ie-admin">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title) ?> | Admin – <?= e(settings()->get('business_name')) ?></title>
    <link rel="icon" href="<?= e(asset('favicon.ico')) ?>" sizes="48x48">
    <link rel="icon" href="<?= e(asset('favicon.png')) ?>" type="image/png" sizes="192x192">
    <link rel="apple-touch-icon" href="<?= e(asset('apple-touch-icon.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Geist:wght@300;400;500;600&family=Geist+Mono:wght@400&display=swap">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
    <script src="<?= e(asset('js/password-toggle.js')) ?>" defer></script>
    <script type="module" src="<?= e(asset('js/app.js')) ?>"></script>
    <?= $this->section('head') ?>
</head>
<body class="h-full ie-body" x-data="{ sidebar: false }" @keydown.escape.window="sidebar = false">
    <a href="#main" class="sr-only z-50 rounded bg-navy px-4 py-2 text-white focus:not-sr-only focus:absolute focus:left-4 focus:top-4">Skip to main content</a>
    <div class="min-h-full lg:flex">
        <div class="fixed inset-0 z-30 bg-navy/50 lg:hidden" x-show="sidebar" x-cloak @click="sidebar = false" aria-hidden="true"></div>
        <aside class="ie-admin__side fixed inset-y-0 left-0 z-40 w-72 -translate-x-full overflow-y-auto bg-navy text-white transition-transform lg:static lg:translate-x-0"
               :class="sidebar ? 'translate-x-0' : '-translate-x-full'" aria-label="Admin navigation">
            <div class="flex items-center justify-between px-5 py-5">
                <a href="<?= e(route('admin.dashboard')) ?>" class="no-underline"><?= component('components/logo', ['light' => true]) ?></a>
                <button type="button" class="rounded p-1 lg:hidden" @click="sidebar = false"><?= icon('x') ?><span class="sr-only">Close navigation</span></button>
            </div>
            <nav class="ie-admin__nav px-3 pb-8">
                <?php foreach ($groups as $group => $items): ?>
                    <?php $visible = array_filter($items, fn ($i) => $router->has($i[0]) && can($i[3])); ?>
                    <?php if ($visible): ?>
                        <p class="ie-admin__group mt-6 px-3"><?= e($group) ?></p>
                        <ul class="mt-2 space-y-0.5">
                            <?php foreach ($visible as [$r, $label, $ic, $perm, $match]): $active = request()->routeIs($match); ?>
                                <li><a href="<?= e(route($r)) ?>" <?= $active ? 'aria-current="page"' : '' ?> class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium no-underline <?= $active ? 'bg-teal text-white' : 'text-white/85 hover:bg-white/10 hover:text-white' ?>"><?= icon($ic, 'h-4 w-4') ?> <?= e($label) ?></a></li>
                            <?php endforeach ?>
                        </ul>
                    <?php endif ?>
                <?php endforeach ?>
                <p class="ie-admin__group mt-6 px-3">Website</p>
                <ul class="mt-2 space-y-0.5">
                    <li><a href="<?= e(route('home')) ?>" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-white/85 no-underline hover:bg-white/10"><?= icon('external', 'h-4 w-4') ?> View public site</a></li>
                </ul>
            </nav>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="ie-admin__top sticky top-0 z-20 flex items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-10">
                <button type="button" class="rounded p-2 text-navy lg:hidden" @click="sidebar = true" :aria-expanded="sidebar.toString()" aria-expanded="false"><?= icon('menu') ?><span class="sr-only">Open navigation</span></button>
                <p class="ie-admin__who hidden sm:block">Signed in as <strong><?= e($user?->name) ?></strong><span class="ie-admin__role"><?= e($user?->roleNames()) ?></span></p>
                <div class="flex items-center gap-3">
                    <?php if ($router->has('admin.profile.edit')): ?><a href="<?= e(route('admin.profile.edit')) ?>" class="btn-secondary btn-sm no-underline"><?= icon('user', 'h-4 w-4') ?> My password</a><?php endif ?>
                    <form method="POST" action="<?= e(route('logout')) ?>"><?= csrf_field() ?><button class="btn-secondary btn-sm" type="submit"><?= icon('logout', 'h-4 w-4') ?> Sign out</button></form>
                </div>
            </header>
            <main id="main" tabindex="-1" class="flex-1 px-4 py-8 focus:outline-none sm:px-6 lg:px-10">
                <div class="mx-auto max-w-7xl">
                    <div class="ie-admin__head mb-6 flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <?php if ($this->hasSection('breadcrumb')): ?><div class="ie-admin__crumb"><?= $this->section('breadcrumb') ?></div><?php endif ?>
                            <?php if (! $this->hasSection('breadcrumb')): ?><p class="ie-admin__crumb">Staff dashboard</p><?php endif ?>
                            <h1 class="ie-admin__title"><?= e($title) ?></h1>
                        </div>
                        <?php if ($this->hasSection('actions')): ?><div class="flex flex-wrap gap-2"><?= $this->section('actions') ?></div><?php endif ?>
                    </div>
                    <?= component('components/flash', ['class' => 'mb-6']) ?>
                    <?= $this->section('content') ?>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
