<?php

use App\Controllers\Public\AppointmentController;

/*
| Public appointment requests. (The deposit payment pages appointments.pay / appointments.pay.start
| belong to the shop module.)
*/
$router->get('/appointments/book', [AppointmentController::class, 'create'])->name('appointments.create');
$router->post('/appointments', [AppointmentController::class, 'store'], ['throttle:appointments'])->name('appointments.store');
$router->get('/appointments/received', [AppointmentController::class, 'received'])->name('appointments.received');
$router->get('/appointments/availability', [AppointmentController::class, 'availability'], ['throttle:60,1'])->name('appointments.availability');
