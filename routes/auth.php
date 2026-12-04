<?php

use App\Controllers\Auth\LoginController;
use App\Controllers\Auth\PasswordResetController;
use App\Controllers\Auth\RegisterController;

/*
| Authentication: sign in / out, customer registration and password reset.
*/
$router->group(['middleware' => ['guest']], function ($router) {
    $router->get('/login', [LoginController::class, 'create'])->name('login');
    $router->post('/login', [LoginController::class, 'store'], ['throttle:login']);

    $router->group(['middleware' => ['customer.accounts']], function ($router) {
        $router->get('/register', [RegisterController::class, 'create'])->name('register');
        $router->post('/register', [RegisterController::class, 'store'], ['throttle:register']);
    });

    $router->get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    $router->post('/forgot-password', [PasswordResetController::class, 'email'], ['throttle:password-reset'])->name('password.email');
    $router->get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    $router->post('/reset-password', [PasswordResetController::class, 'update'], ['throttle:password-reset'])->name('password.update');
});

$router->post('/logout', [LoginController::class, 'destroy'], ['auth'])->name('logout');
