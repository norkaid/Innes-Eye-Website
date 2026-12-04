<?php

use App\Controllers\Customer\AccountController;
use App\Controllers\Customer\AppointmentController;

/*
| Customer account area. Appointment URLs use the reference code, as in the original.
*/
$router->group(['prefix' => '/account', 'name' => 'account.', 'middleware' => ['auth', 'customer.accounts', 'customer']], function ($router) {
    $router->get('/', [AccountController::class, 'index'])->name('index');
    $router->get('/profile', [AccountController::class, 'edit'])->name('profile');
    $router->patch('/profile', [AccountController::class, 'update'])->name('profile.update');
    $router->put('/password', [AccountController::class, 'password'])->name('password');

    $router->get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    $router->get('/appointments/{appointment}', [AppointmentController::class, 'show'])->name('appointments.show');
    $router->post('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('appointments.cancel');
    $router->post('/appointments/{appointment}/request-reschedule', [AppointmentController::class, 'reschedule'])->name('appointments.reschedule');

    $router->get('/enquiries', [AccountController::class, 'enquiries'])->name('enquiries');
    $router->get('/orders', [AccountController::class, 'orders'])->name('orders');
    $router->get('/notifications', [AccountController::class, 'notifications'])->name('notifications');
});
