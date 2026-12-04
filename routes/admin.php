<?php

use App\Controllers\Admin\ActivityController;
use App\Controllers\Admin\CustomerController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\DatabaseController;
use App\Controllers\Admin\ProfileController;
use App\Controllers\Admin\ReportController;
use App\Controllers\Admin\StaffController;

/*
| Admin dashboard (staff only; every action is permission-checked).
| This file holds the dashboard and the admin operations modules: customers, staff, reports,
| activity log, database browser and the signed-in staff member's own password.
| Other admin modules register their routes in their own files with the same group attributes.
*/
$router->group(['prefix' => '/admin', 'name' => 'admin.', 'middleware' => ['auth', 'staff']], function ($router) {
    $router->get('/', [DashboardController::class, '__invoke'])->name('dashboard');

    // Customers
    $router->get('/customers', [CustomerController::class, 'index'], ['can:customers.view'])->name('customers.index');
    $router->get('/customers/{customer}', [CustomerController::class, 'show'], ['can:customers.view'])->name('customers.show')->where('customer', '\d+');
    $router->get('/customers/{customer}/edit', [CustomerController::class, 'edit'], ['can:customers.view', 'can:customers.manage'])->name('customers.edit')->where('customer', '\d+');
    $router->patch('/customers/{customer}', [CustomerController::class, 'update'], ['can:customers.view', 'can:customers.manage'])->name('customers.update')->where('customer', '\d+');
    $router->patch('/customers/{customer}/status', [CustomerController::class, 'toggle'], ['can:customers.view', 'can:customers.manage'])->name('customers.toggle')->where('customer', '\d+');

    // Read-only database browser
    $router->get('/database', [DatabaseController::class, 'index'], ['can:database.view'])->name('database.index');
    $router->get('/database/{table}', [DatabaseController::class, 'show'], ['can:database.view'])->name('database.show')->where('table', '[A-Za-z0-9_]+');

    // Staff accounts and roles
    $router->get('/staff', [StaffController::class, 'index'], ['can:staff.manage'])->name('staff.index');
    $router->get('/staff/create', [StaffController::class, 'create'], ['can:staff.manage'])->name('staff.create');
    $router->post('/staff', [StaffController::class, 'store'], ['can:staff.manage'])->name('staff.store');
    $router->get('/staff/{staff}/edit', [StaffController::class, 'edit'], ['can:staff.manage'])->name('staff.edit')->where('staff', '\d+');
    $router->put('/staff/{staff}', [StaffController::class, 'update'], ['can:staff.manage'])->name('staff.update')->where('staff', '\d+');
    $router->patch('/staff/{staff}', [StaffController::class, 'update'], ['can:staff.manage'])->where('staff', '\d+');
    $router->patch('/staff/{staff}/status', [StaffController::class, 'toggle'], ['can:staff.manage'])->name('staff.toggle')->where('staff', '\d+');

    // Reports
    $router->get('/reports', [ReportController::class, 'index'], ['can:reports.view'])->name('reports.index');
    $router->get('/reports/export', [ReportController::class, 'export'], ['can:reports.view', 'can:reports.export'])->name('reports.export');

    $router->get('/activity', [ActivityController::class, '__invoke'], ['can:audit.view'])->name('activity');

    // Own password
    $router->get('/password', [ProfileController::class, 'edit'])->name('profile.edit');
    $router->put('/password', [ProfileController::class, 'update'])->name('profile.update');
});
