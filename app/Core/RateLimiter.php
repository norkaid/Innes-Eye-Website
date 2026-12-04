<?php

namespace App\Core;

/** Counts attempts per key in the rate_limits table. */
class RateLimiter
{
    public static function tooManyAttempts(string $key, int $max): bool
    {
        $row = self::row($key);

        return $row && (int) $row->hits >= $max;
    }

    public static function hit(string $key, int $decaySeconds = 60): int
    {
        $key = self::hashKey($key);
        $now = time();
        DB::affecting(
            'INSERT INTO rate_limits (`key`, hits, reset_at) VALUES (?, 1, ?)
             ON DUPLICATE KEY UPDATE hits = IF(reset_at <= ?, 1, hits + 1), reset_at = IF(reset_at <= ?, VALUES(reset_at), reset_at)',
            [$key, $now + $decaySeconds, $now, $now]
        );

        return (int) DB::scalar('SELECT hits FROM rate_limits WHERE `key` = ?', [$key]);
    }

    public static function availableIn(string $key): int
    {
        $row = self::row($key);

        return $row ? max(1, (int) $row->reset_at - time()) : 0;
    }

    public static function clear(string $key): void
    {
        DB::affecting('DELETE FROM rate_limits WHERE `key` = ?', [self::hashKey($key)]);
    }

    private static function row(string $key): ?object
    {
        $row = DB::first('SELECT hits, reset_at FROM rate_limits WHERE `key` = ?', [self::hashKey($key)]);
        if ($row && (int) $row->reset_at <= time()) {
            return null;
        }

        return $row;
    }

    private static function hashKey(string $key): string
    {
        return hash('sha256', $key);
    }
}
