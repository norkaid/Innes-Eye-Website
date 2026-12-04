<?php

namespace App\Core;

/** Signed links that work without signing in but cannot be guessed or altered. */
class Url
{
    /** Signed URL for a named route, optionally expiring. */
    public static function signedRoute(string $name, array|string|int $params = [], ?\DateTimeInterface $expires = null): string
    {
        $params = is_array($params) ? $params : [$params];
        if ($expires) {
            $params['expires'] = $expires->getTimestamp();
        }
        $url = App::router()->url($name, $params, false);

        return url($url).(str_contains($url, '?') ? '&' : '?').'signature='.self::sign($url);
    }

    public static function hasValidSignature(Request $request): bool
    {
        $signature = (string) ($request->query['signature'] ?? '');
        $query = $request->query;
        unset($query['signature']);
        $expires = $query['expires'] ?? null;
        $relative = $request->path.($query ? '?'.http_build_query($query) : '');

        return $signature !== ''
            && hash_equals(self::sign($relative), $signature)
            && ($expires === null || (int) $expires > time());
    }

    private static function sign(string $relativeUrl): string
    {
        return hash_hmac('sha256', $relativeUrl, Crypt::key());
    }
}
