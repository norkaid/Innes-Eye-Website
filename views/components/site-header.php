<?php
/** Fixed site header. Data: $overHero (bool) – transparent with white text over a full-screen hero until scrolled. */
$shopOn = app(App\Services\ShopService::class)->enabled();
$cartCount = $shopOn ? app(App\Services\CartService::class)->count() : 0;
$user = auth_user();
$nav = [
    ['label' => 'Services', 'route' => 'services.index', 'match' => 'services.*'],
    ['label' => 'Frames', 'route' => 'products.index', 'match' => 'products.*'],
    ['label' => 'Branches', 'route' => 'branches.index', 'match' => 'branches.*'],
    ['label' => 'Eye health', 'route' => 'articles.index', 'match' => 'articles.*'],
    ['label' => 'About', 'route' => 'about', 'match' => 'about'],
    ['label' => 'Contact', 'route' => 'contact', 'match' => 'contact'],
];
$unread = $user && $user->isCustomer() ? $user->unreadNotificationCount() : 0;
$accountUrl = $user ? ($user->isStaff() ? route('admin.dashboard') : ($unread ? route('account.notifications') : route('account.index'))) : route('login');
$accountLabel = $user ? ($user->isStaff() ? 'Dashboard' : 'My account') : 'Sign in';
?>
<?= component('components/demo-banner') ?>
<header class="ie-header<?= ! empty($overHero) ? ' ie-header--over' : '' ?>" x-data="{ open: false }" @keydown.escape.window="open = false">
    <div class="ie-container ie-header__in">
        <a href="<?= e(route('home')) ?>" class="ie-header__logo" aria-label="<?= e(settings()->get('business_name')) ?> – home">
            <?= component('components/brand') ?>
        </a>
        <nav aria-label="Main">
            <ul class="ie-nav">
                <?php foreach ($nav as $item): $active = request()->routeIs($item['match']); ?>
                    <li><a href="<?= e(route($item['route'])) ?>" <?= $active ? 'aria-current="page"' : '' ?>><?= e($item['label']) ?></a></li>
                <?php endforeach ?>
            </ul>
        </nav>
        <div class="ie-header__actions">
            <a href="<?= e($accountUrl) ?>" class="ie-icon-btn ie-hide-sm"><?= icon('user', 'h-5 w-5') ?><span><?= e($accountLabel) ?></span><?php if ($unread): ?><span class="ie-badge-count"><?= (int) $unread ?></span><span class="ie-sr"> new notifications</span><?php endif ?></a>
            <?php if ($shopOn): ?>
                <a href="<?= e(route('shop.cart')) ?>" class="ie-icon-btn" <?= request()->routeIs('shop.*') ? 'aria-current="page"' : '' ?>><?= icon('cart', 'h-5 w-5') ?><span class="ie-sr">Cart,</span><?php if ($cartCount): ?><span class="ie-badge-count"><?= (int) $cartCount ?></span><?php endif ?><span class="ie-sr"><?= (int) $cartCount ?> items</span></a>
            <?php endif ?>
            <a href="<?= e(route('appointments.create')) ?>" class="ie-btn ie-btn--accent ie-hide-sm">Book Appointment <svg class="ie-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
            <button type="button" class="ie-icon-btn ie-menu-btn" @click="open = true; document.body.classList.add('ie-lock')" aria-controls="ie-drawer" :aria-expanded="open.toString()" aria-expanded="false">
                <?= icon('menu', 'h-6 w-6') ?><span class="ie-sr">Open menu</span>
            </button>
        </div>
    </div>

    <div id="ie-drawer" class="ie-drawer" x-show="open" x-cloak x-transition.opacity role="dialog" aria-modal="true" aria-label="Menu" @keydown.escape="open = false; document.body.classList.remove('ie-lock')">
        <div class="ie-drawer__top">
            <a href="<?= e(route('home')) ?>" class="ie-header__logo"><?= component('components/brand') ?></a>
            <button type="button" class="ie-icon-btn" @click="open = false; document.body.classList.remove('ie-lock')"><?= icon('x', 'h-6 w-6') ?><span class="ie-sr">Close menu</span></button>
        </div>
        <nav aria-label="Mobile">
            <a href="<?= e(route('home')) ?>">Home <?= icon('arrow-right', 'h-5 w-5') ?></a>
            <?php foreach ($nav as $item): ?>
                <a href="<?= e(route($item['route'])) ?>" <?= request()->routeIs($item['match']) ? 'aria-current="page"' : '' ?>><?= e($item['label']) ?> <?= icon('arrow-right', 'h-5 w-5') ?></a>
            <?php endforeach ?>
            <a href="<?= e($accountUrl) ?>"><?= e($accountLabel) ?> <?= icon('arrow-right', 'h-5 w-5') ?></a>
        </nav>
        <a href="<?= e(route('appointments.create')) ?>" class="ie-btn ie-btn--accent ie-btn--lg ie-btn--block">Book Appointment</a>
    </div>
</header>
