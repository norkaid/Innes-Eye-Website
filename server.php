<?php

/*
 * Router for PHP's built-in web server (local use only):
 *   php -S localhost:8000 -t public server.php
 * Serves files from public/ directly and everything else through public/index.php.
 */

$path = urldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
if ($path !== '/' && is_file(__DIR__.'/public'.$path)) {
    return false;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__.'/public/index.php';
