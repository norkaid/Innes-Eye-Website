<?php

/*
 * Every web request starts here. Only this public/ folder may be reachable from the web.
 */

require __DIR__.'/../app/bootstrap.php';

App\Core\App::handleWeb()->send();
