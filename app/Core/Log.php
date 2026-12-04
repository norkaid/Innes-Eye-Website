<?php

namespace App\Core;

/** Appends lines to storage/logs/app.log. Never log passwords, keys or message bodies with medical details. */
class Log
{
    public static function info(string $message, array $context = []): void
    {
        self::write('INFO', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::write('WARNING', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::write('ERROR', $message, $context);
    }

    private static function write(string $level, string $message, array $context): void
    {
        $line = '['.date('Y-m-d H:i:s').'] '.(config('app.env') ?? 'app').'.'.$level.': '.$message
            .($context ? ' '.json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '').PHP_EOL;
        @file_put_contents(BASE_PATH.'/storage/logs/app.log', $line, FILE_APPEND | LOCK_EX);
    }
}
