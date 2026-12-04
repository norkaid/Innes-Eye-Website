<?php $this->layout('layouts/account', ['title' => 'My orders']); $router = App\Core\App::router(); ?>
<?php if ($orders->isEmpty()): ?>
    <div class="ie-empty">
        <h2 class="ie-h4">No orders yet</h2>
        <p>Orders you place while signed in will appear here.<?= $router->has('products.index') ? ' <a href="'.e(route('products.index')).'">Browse frames and lenses</a>.' : '' ?></p>
    </div>
<?php endif ?>
<?php foreach ($orders as $order): ?>
    <article class="ie-panel">
        <div class="ie-row" style="justify-content:space-between;align-items:flex-start">
            <div>
                <h2 class="ie-h4"><?php if ($router->has('shop.orders.show')): ?><a href="<?= e($order->publicUrl()) ?>"><?= e($order->reference) ?></a><?php else: ?><?= e($order->reference) ?><?php endif ?></h2>
                <p class="ie-small ie-muted" style="margin-top:4px">Placed <?= e($order->created_at->format('j M Y, H:i')) ?> · <?= e(App\Services\ShopService::money($order->total)) ?> · <?= e($order->fulfilmentLabel()) ?></p>
            </div>
            <div class="ie-row" style="gap:6px"><?= component('components/status-chip', ['status' => $order->status]) ?><?= component('components/status-chip', ['status' => $order->payment_status]) ?></div>
        </div>
        <p class="ie-small" style="margin-top:16px;color:var(--ie-ink-2)"><?= e($order->shortSummary()) ?></p>
    </article>
<?php endforeach ?>
<?= $orders->links() ?>
