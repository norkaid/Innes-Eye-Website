<?php

namespace App\Core;

/** Encrypts small values with APP_KEY (AES-256-GCM). */
class Crypt
{
    public static function key(): string
    {
        $key = (string) config('app.key');
        if ($key === '') {
            throw new \RuntimeException('APP_KEY is not set. Run: php bin/innes key:generate');
        }
        if (str_starts_with($key, 'base64:')) {
            $key = (string) base64_decode(substr($key, 7), true);
        }

        return hash('sha256', $key, true);
    }

    public static function encrypt(mixed $value): string
    {
        $iv = random_bytes(12);
        $cipher = openssl_encrypt(serialize($value), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);

        return rtrim(strtr(base64_encode($iv.$tag.$cipher), '+/', '-_'), '=');
    }

    /** Returns null when the value was altered or is not ours. */
    public static function decrypt(string $payload): mixed
    {
        $raw = base64_decode(strtr($payload, '-_', '+/'), true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));

        return $plain === false ? null : unserialize($plain, ['allowed_classes' => false]);
    }

    public static function generateKey(): string
    {
        return 'base64:'.base64_encode(random_bytes(32));
    }
}
