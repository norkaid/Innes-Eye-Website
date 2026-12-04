<?php
/** Data: $stats, and (by permission) $awaiting, $todays, $recentEnquiries, $activity. */
$this->layout('layouts/admin', ['title' => 'Dashboard']);
// Links into other admin modules (only printed when that module is installed).
$link = fn (string $name, array|int|string $params = []) => App\Core\App::router()->has($name) ? route($name, $params) : null;
?>
<?php if ($stats): ?>
    <section aria-label="Summary" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <?php if (isset($stats['pending'])): ?><?= component('components/admin/stat-card', ['label' => 'Requests awaiting review', 'value' => $stats['pending'], 'icon' => 'clock', 'href' => $link('admin.appointments.index', ['status' => 'pending']), 'note' => 'Pending and reschedule requests']) ?><?php endif ?>
        <?php if (! empty($stats['awaiting_deposit'])): ?><?= component('components/admin/stat-card', ['label' => 'Waiting for deposit', 'value' => $stats['awaiting_deposit'], 'icon' => 'card', 'href' => $link('admin.appointments.index', ['status' => 'pending', 'payment' => 'unpaid']), 'note' => 'Cannot be confirmed until paid']) ?><?php endif ?>
        <?php if (isset($stats['confirmed_upcoming'])): ?><?= component('components/admin/stat-card', ['label' => 'Upcoming confirmed', 'value' => $stats['confirmed_upcoming'], 'icon' => 'calendar', 'href' => $link('admin.appointments.index', ['status' => 'confirmed'])]) ?><?php endif ?>
        <?php if (isset($stats['new_enquiries'])): ?><?= component('components/admin/stat-card', ['label' => 'New enquiries', 'value' => $stats['new_enquiries'], 'icon' => 'inbox', 'href' => $link('admin.enquiries.index', ['status' => 'new'])]) ?><?php endif ?>
        <?php if (isset($stats['orders_to_prepare'])): ?><?= component('components/admin/stat-card', ['label' => 'Paid orders to prepare', 'value' => $stats['orders_to_prepare'], 'icon' => 'cart', 'href' => $link('admin.orders.index', ['status' => 'paid'])]) ?><?php endif ?>
        <?php if (isset($stats['paid_this_month'])): ?><?= component('components/admin/stat-card', ['label' => 'Received online this month', 'value' => \App\Services\ShopService::money($stats['paid_this_month']), 'icon' => 'card', 'href' => $link('admin.payments.index', ['status' => 'success'])]) ?><?php endif ?>
        <?php if (isset($stats['services'])): ?><?= component('components/admin/stat-card', ['label' => 'Published services', 'value' => $stats['services'], 'icon' => 'eye', 'href' => $link('admin.services.index')]) ?><?php endif ?>
        <?php if (isset($stats['products'])): ?><?= component('components/admin/stat-card', ['label' => 'Published products', 'value' => $stats['products'], 'icon' => 'glasses', 'href' => $link('admin.products.index')]) ?><?php endif ?>
    </section>
<?php endif ?>

<div class="mt-8 grid gap-6 xl:grid-cols-2">
    <?php if (isset($awaiting)): ?>
        <section class="card p-6" aria-labelledby="awaiting-h">
            <div class="flex items-center justify-between"><h2 id="awaiting-h" class="text-lg font-semibold">Oldest requests awaiting review</h2><a href="<?= e($link('admin.appointments.index') ?? '#') ?>" class="text-sm font-semibold">All</a></div>
            <?php if ($awaiting === []): ?>
                <p class="mt-4 text-sm">Nothing waiting – all requests have been reviewed.</p>
            <?php else: ?>
                <ul class="mt-4 divide-y divide-navy/10">
                    <?php foreach ($awaiting as $a): ?>
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                            <div>
                                <a href="<?= e($link('admin.appointments.show', $a->reference_code) ?? '#') ?>" class="font-semibold"><?= e($a->customer_name) ?></a>
                                <p class="text-xs"><?= e($a->service?->name) ?> · <?= e($a->branch?->name) ?> · requested <?= e($a->requestedStart()->format('D j M, H:i')) ?></p>
                            </div>
                            <?= component('components/status-badge', ['status' => $a->status, 'size' => 'sm']) ?>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </section>
    <?php endif ?>
    <?php if (isset($todays)): ?>
        <section class="card p-6" aria-labelledby="today-h">
            <h2 id="today-h" class="text-lg font-semibold">Today's confirmed appointments</h2>
            <?php if ($todays === []): ?>
                <p class="mt-4 text-sm">No confirmed appointments today.</p>
            <?php else: ?>
                <ul class="mt-4 divide-y divide-navy/10">
                    <?php foreach ($todays as $a): ?>
                        <li class="flex items-center justify-between py-3 text-sm"><span><strong class="text-navy"><?= e($a->confirmed_start_at->format('H:i')) ?></strong> · <a href="<?= e($link('admin.appointments.show', $a->reference_code) ?? '#') ?>"><?= e($a->customer_name) ?></a></span><span><?= e($a->branch?->name) ?></span></li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </section>
    <?php endif ?>
    <?php if (isset($recentEnquiries)): ?>
        <section class="card p-6" aria-labelledby="enq-h">
            <div class="flex items-center justify-between"><h2 id="enq-h" class="text-lg font-semibold">Recent enquiries</h2><a href="<?= e($link('admin.enquiries.index') ?? '#') ?>" class="text-sm font-semibold">All</a></div>
            <?php if ($recentEnquiries === []): ?>
                <p class="mt-4 text-sm">No enquiries yet.</p>
            <?php else: ?>
                <ul class="mt-4 divide-y divide-navy/10">
                    <?php foreach ($recentEnquiries as $en): ?>
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                            <div><a href="<?= e($link('admin.enquiries.show', $en->id) ?? '#') ?>" class="font-semibold"><?= e($en->subject) ?></a><p class="text-xs"><?= e($en->name) ?> · <?= e($en->created_at?->diffForHumans()) ?></p></div>
                            <?= component('components/status-badge', ['status' => $en->status, 'size' => 'sm']) ?>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </section>
    <?php endif ?>
    <?php if (isset($activity)): ?>
        <section class="card p-6" aria-labelledby="act-h">
            <div class="flex items-center justify-between"><h2 id="act-h" class="text-lg font-semibold">Recent administrative activity</h2><a href="<?= e(route('admin.activity')) ?>" class="text-sm font-semibold">All</a></div>
            <?php if ($activity === []): ?>
                <p class="mt-4 text-sm">No activity recorded yet.</p>
            <?php else: ?>
                <ul class="mt-4 space-y-2 text-sm">
                    <?php foreach ($activity as $log): ?>
                        <li><span class="font-semibold text-navy"><?= e($log->user?->name ?? 'System') ?></span> <?= e($log->description()) ?> <span class="text-xs">· <?= e($log->created_at?->diffForHumans()) ?></span></li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </section>
    <?php endif ?>
</div>

<?php if (! $stats && ! isset($activity)): ?>
    <?= component('components/empty-state', ['title' => 'Welcome', 'icon' => 'home', 'slot' => 'Use the navigation to manage the areas your role gives you access to.']) ?>
<?php endif ?>
