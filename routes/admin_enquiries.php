<?php

/*
 * Admin → Enquiries. Owned by the public-site / enquiries module.
 */

use App\Controllers\Admin\EnquiryController;

/** @var App\Core\Router $router */
$router->group(['prefix' => '/admin', 'name' => 'admin.', 'middleware' => ['auth', 'staff']], function ($router) {
    $router->get('/enquiries', [EnquiryController::class, 'index'], ['can:enquiries.view'])->name('enquiries.index');
    $router->get('/enquiries/{enquiry}', [EnquiryController::class, 'show'], ['can:enquiries.view'])->name('enquiries.show')->where('enquiry', '\d+');
    $router->patch('/enquiries/{enquiry}', [EnquiryController::class, 'update'], ['can:enquiries.view', 'can:enquiries.manage'])->name('enquiries.update')->where('enquiry', '\d+');
    $router->post('/enquiries/{enquiry}/notes', [EnquiryController::class, 'note'], ['can:enquiries.view', 'can:enquiries.manage'])->name('enquiries.notes.store')->where('enquiry', '\d+');
});
