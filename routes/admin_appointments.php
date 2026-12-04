<?php

use App\Controllers\Admin\AppointmentController;

/*
| Admin: appointment requests. URLs use the reference code, as in the original.
*/
$router->group(['prefix' => '/admin', 'name' => 'admin.', 'middleware' => ['auth', 'staff', 'can:appointments.view']], function ($router) {
    $router->get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    $router->get('/appointments/{appointment}', [AppointmentController::class, 'show'])->name('appointments.show');
    $router->patch('/appointments/{appointment}', [AppointmentController::class, 'update'], ['can:appointments.manage'])->name('appointments.update');
    $router->patch('/appointments/{appointment}/note', [AppointmentController::class, 'note'], ['can:appointments.manage'])->name('appointments.note');
    $router->post('/appointments/{appointment}/deposit', [AppointmentController::class, 'recordDeposit'], ['can:appointments.manage'])->name('appointments.deposit');
    $router->post('/appointments/{appointment}/refund', [AppointmentController::class, 'refund'], ['can:appointments.manage'])->name('appointments.refund');
});
