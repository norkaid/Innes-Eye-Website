<?php

/*
| Shop and online payments (Paystack)
*/

use App\Controllers\Public\AppointmentPaymentController;
use App\Controllers\Public\OrderController;
use App\Controllers\Public\PaymentController;
use App\Controllers\Public\ShopController;

/** @var App\Core\Router $router */
$router->group(['middleware' => ['shop']], function ($router) {
    $router->get('/cart', [ShopController::class, 'cart'])->name('shop.cart');
    $router->post('/cart', [ShopController::class, 'add'])->name('shop.cart.add');
    $router->patch('/cart', [ShopController::class, 'update'])->name('shop.cart.update');
    $router->delete('/cart/{product}', [ShopController::class, 'remove'])->name('shop.cart.remove')->where('product', '\d+');
    $router->get('/checkout', [ShopController::class, 'checkout'])->name('shop.checkout');
    $router->post('/checkout', [ShopController::class, 'placeOrder'], ['throttle:checkout'])->name('shop.checkout.store');
});

// Signed links (sent by email / shown after checkout) – work without signing in, cannot be guessed.
// Orders are looked up by reference, appointments by reference_code.
$router->group(['middleware' => ['signed']], function ($router) {
    $router->get('/orders/{order}', [OrderController::class, 'show'])->name('shop.orders.show');
    $router->post('/orders/{order}/pay', [OrderController::class, 'pay'], ['throttle:checkout'])->name('shop.orders.pay');
    $router->get('/appointments/{appointment}/pay', [AppointmentPaymentController::class, 'show'])->name('appointments.pay');
    $router->post('/appointments/{appointment}/pay', [AppointmentPaymentController::class, 'pay'], ['throttle:checkout'])->name('appointments.pay.start');
});

$router->get('/payments/callback', [PaymentController::class, 'callback'], ['throttle:30,1'])->name('payments.callback');
// Exempt from CSRF (App\Core\Middleware::CSRF_EXCEPT): authenticated by the x-paystack-signature HMAC instead.
$router->post('/paystack/webhook', [PaymentController::class, 'webhook'], ['throttle:120,1'])->name('paystack.webhook');
