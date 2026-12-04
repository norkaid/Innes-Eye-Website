<?php

/*
 * Loads the application: autoloader, .env, configuration, error handling and timezone.
 * Used by public/index.php (web), bin/innes (command line) and bin/test (tests).
 */

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = BASE_PATH.'/app/'.str_replace('\\', '/', substr($class, 4)).'.php';
    } elseif (str_starts_with($class, 'Database\\Seeds\\')) {
        $file = BASE_PATH.'/database/seeds/'.substr($class, 15).'.php';
    } elseif (str_starts_with($class, 'Tests\\')) {
        $file = BASE_PATH.'/tests/'.str_replace('\\', '/', substr($class, 6)).'.php';
    } else {
        return;
    }
    if (is_file($file)) {
        require $file;
    }
});

require BASE_PATH.'/app/helpers.php';

App\Core\Env::load(BASE_PATH.'/.env');
App\Core\Config::load(BASE_PATH.'/config');

date_default_timezone_set((string) config('app.timezone', 'Africa/Accra'));
mb_internal_encoding('UTF-8');

App\Core\ErrorHandler::register();
