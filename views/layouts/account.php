<?php /** Customer account pages: $this->layout('layouts/account', ['title' => 'My orders']); Slim left list + content panels. */ ?>
<?php
$this->layout('layouts/public', ['title' => $title, 'noindex' => true]);
$unread = auth_user()?->unreadNotificationCount() ?? 0;
$links = [
    ['account.index', 'Overview', 'home', 'account.index'],
    ['account.notifications', 'Notifications', 'bell', 'account.notifications'],
    ['account.appointments.index', 'Appointment requests', 'calendar', 'account.appointments.*'],
    ['account.orders', 'My orders', 'cart', 'account.orders'],
    ['account.enquiries', 'My enquiries', 'inbox', 'account.enquiries'],
    ['account.profile', 'Profile & password', 'user', 'account.profile*'],
];
?>
<section class="ie-pagehead ie-pagehead--slim">
    <div class="ie-container">
        <p class="ie-eyebrow">My account</p>
        <h1 class="ie-h2"><?= e($title) ?></h1>
    </div>
</section>
<div class="ie-container ie-acct">
    <nav aria-label="Account" class="ie-acct__nav">
        <ul>
            <?php foreach ($links as [$r, $label, $ic, $match]): $active = request()->routeIs($match); ?>
                <li><a href="<?= e(route($r)) ?>" <?= $active ? 'aria-current="page"' : '' ?>><?= icon($ic, '') ?> <?= e($label) ?><?php if ($r === 'account.notifications' && $unread): ?><span class="ie-badge-count"><?= (int) $unread ?><span class="ie-sr"> new</span></span><?php endif ?></a></li>
            <?php endforeach ?>
            <li>
                <form method="POST" action="<?= e(route('logout')) ?>"><?= csrf_field() ?><button type="submit"><?= icon('logout', '') ?> Sign out</button></form>
            </li>
        </ul>
    </nav>
    <div class="ie-acct__main">
        <?= component('components/flash') ?>
        <?= $this->section('content') ?>
    </div>
</div>
