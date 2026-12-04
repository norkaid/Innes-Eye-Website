<?php

/*
| Admin: shop orders and Paystack payments
*/

use App\Controllers\Admin\OrderController;
use App\Controllers\Admin\PaymentController;

/** @var App\Core\Router $router */
$router->group(['prefix' => '/admin', 'name' => 'admin.', 'middleware' => ['auth', 'staff']], function ($router) {
    // Orders are looked up by reference, as in the original.
    $router->group(['middleware' => ['can:orders.view']], function ($router) {
        $router->get('/orders', [OrderController::class, 'index'])->name('orders.index');
        $router->get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        $router->patch('/orders/{order}', [OrderController::class, 'update'], ['can:orders.manage'])->name('orders.update');
        $router->patch('/orders/{order}/note', [OrderController::class, 'note'], ['can:orders.manage'])->name('orders.note');
        $router->post('/orders/{order}/refund', [OrderController::class, 'refund'], ['can:orders.manage'])->name('orders.refund');
    });

    $router->group(['middleware' => ['can:payments.view']], function ($router) {
        $router->get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        $router->post('/payments/{payment}/recheck', [PaymentController::class, 'recheck'])->name('payments.recheck')->where('payment', '\d+');
    });
});
