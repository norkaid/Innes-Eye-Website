<?php

namespace App\Core;

/** Turns PHP warnings into exceptions and writes errors to storage/logs/app.log. */
class ErrorHandler
{
    public static function register(): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', PHP_SAPI === 'cli' ? '1' : '0');
        set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
            if (! (error_reporting() & $severity)) {
                return false;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });
    }

    public static function report(\Throwable $e): void
    {
        Log::error(get_class($e).': '.$e->getMessage().' in '.$e->getFile().':'.$e->getLine()."\n".$e->getTraceAsString());
    }
}
