<?php

namespace App\Core;

/**
 * Route middleware by name. A check returns a Response to stop the request (e.g. a redirect),
 * throws HttpException, or returns null to continue.
 *
 *   auth · guest · staff · customer · customer.accounts · shop · signed
 *   can:<permission>            e.g. can:appointments.manage
 *   throttle:<name>             a limiter defined in LIMITERS below
 *   throttle:<max>,<minutes>    e.g. throttle:60,1
 */
class Middleware
{
    /** Named rate limiters: list of [max attempts, decay minutes] per client IP. */
    public const LIMITERS = [
        'appointments' => [[5, 1], [20, 60]],
        'contact' => [[5, 1], [20, 60]],
        'login' => [[10, 1]],
        'register' => [[10, 60]],
        'checkout' => [[6, 1], [30, 60]],
        'password-reset' => [[5, 1]],
    ];

    /** Paths that skip the CSRF check (authenticated another way). */
    public const CSRF_EXCEPT = ['/paystack/webhook'];

    public static function run(string $name, Request $request): ?Response
    {
        [$name, $arg] = array_pad(explode(':', $name, 2), 2, null);

        return match ($name) {
            'auth' => self::auth($request),
            'guest' => self::guest(),
            'staff' => self::staff(),
            'customer' => self::customer(),
            'customer.accounts' => self::featureOrNotFound((bool) config('innes.features.customer_accounts')),
            'shop' => self::featureOrNotFound(app(\App\Services\ShopService::class)->enabled()),
            'signed' => self::signed($request),
            'can' => self::can((string) $arg),
            'throttle' => self::throttle($request, (string) $arg),
            default => throw new \RuntimeException("Unknown middleware {$name}"),
        };
    }

    private static function auth(Request $request): ?Response
    {
        if (Auth::check()) {
            return null;
        }
        if ($request->expectsJson()) {
            throw new HttpException(401);
        }
        if ($request->isMethod('GET')) {
            session()->put('url.intended', $request->fullUrl());
        }

        return Response::redirect(route('login'));
    }

    private static function guest(): ?Response
    {
        $user = Auth::user();
        if (! $user) {
            return null;
        }

        return Response::redirect($user->isStaff() ? route('admin.dashboard') : (config('innes.features.customer_accounts') ? route('account.index') : route('home')));
    }

    /** Only active staff with dashboard access may enter /admin. */
    private static function staff(): ?Response
    {
        $user = Auth::user();
        if (! ($user && $user->isStaff() && $user->is_active && $user->hasPermission('dashboard.view'))) {
            throw new HttpException(403);
        }

        return null;
    }

    private static function customer(): ?Response
    {
        $user = Auth::user();
        if ($user?->isStaff()) {
            return Response::redirect(route('admin.dashboard'));
        }
        if (! $user?->isCustomer()) {
            throw new HttpException(403);
        }

        return null;
    }

    private static function featureOrNotFound(bool $enabled): ?Response
    {
        if (! $enabled) {
            throw new HttpException(404);
        }

        return null;
    }

    private static function signed(Request $request): ?Response
    {
        if (! Url::hasValidSignature($request)) {
            throw new HttpException(403, 'This link is invalid or has expired.');
        }

        return null;
    }

    private static function can(string $permission): ?Response
    {
        if (! can($permission)) {
            throw new HttpException(403);
        }

        return null;
    }

    private static function throttle(Request $request, string $arg): ?Response
    {
        if (isset(self::LIMITERS[$arg])) {
            $limits = self::LIMITERS[$arg];
            $key = $arg;
        } else {
            [$max, $minutes] = array_map('intval', explode(',', $arg)) + [60, 1];
            $limits = [[$max ?: 60, $minutes ?: 1]];
            $key = $request->routeName ?? $request->path;
        }
        foreach ($limits as [$max, $minutes]) {
            $limiterKey = "throttle:{$key}:{$max}:{$minutes}:".$request->ip();
            if (RateLimiter::tooManyAttempts($limiterKey, $max)) {
                throw new HttpException(429, 'Too many requests. Please wait a moment and try again.', ['Retry-After' => (string) RateLimiter::availableIn($limiterKey)]);
            }
            RateLimiter::hit($limiterKey, $minutes * 60);
        }

        return null;
    }

    /** Ends the session immediately if an account is deactivated while signed in. */
    public static function logoutInactive(Request $request): ?Response
    {
        $user = Auth::user();
        if ($user && ! $user->is_active) {
            Auth::logout();

            return Response::redirect(route('login'))->withErrors(['email' => 'Your account has been deactivated. Please contact the centre.']);
        }

        return null;
    }

    public static function verifyCsrf(Request $request): void
    {
        if (in_array($request->method, ['GET', 'HEAD', 'OPTIONS'], true) || in_array($request->path, self::CSRF_EXCEPT, true)) {
            return;
        }
        // A body larger than post_max_size arrives empty: explain instead of "page expired".
        $length = (int) ($request->server['CONTENT_LENGTH'] ?? 0);
        $limit = self::iniBytes((string) ini_get('post_max_size'));
        if ($limit > 0 && $length > $limit) {
            throw new HttpException(413);
        }
        $token = $request->post['_token'] ?? $request->header('X-CSRF-TOKEN');
        if (! is_string($token) || ! hash_equals(session()->token(), $token)) {
            throw new HttpException(419, 'This page has expired. Please go back, refresh the page and try again.');
        }
    }

    public static function iniBytes(string $value): int
    {
        $value = trim($value);
        $n = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }

    public static function securityHeaders(Request $request, Response $response): Response
    {
        $response->header('X-Content-Type-Options', 'nosniff');
        $response->header('X-Frame-Options', 'SAMEORIGIN');
        $response->header('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->header('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if ($request->isSecure()) {
            $response->header('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        // Private pages must never be cached by shared caches (public images are fine to cache).
        if (Auth::check() && $request->routeName !== 'media.file') {
            $response->header('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
