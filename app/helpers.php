<?php

/*
 * Global helper functions used by controllers, services and templates.
 */

use App\Core\App;
use App\Core\Auth;
use App\Core\Config;
use App\Core\Container;
use App\Core\Env;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;

function env(string $key, mixed $default = null): mixed
{
    return Env::get($key, $default);
}

function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

/** @template T @param class-string<T> $class @return T */
function app(string $class): object
{
    return Container::get($class);
}

function request(): Request
{
    return App::request();
}

function session(): Session
{
    return App::session();
}

/** Escape for HTML. Use for every value printed in a template. */
function e(mixed $value): string
{
    if ($value instanceof BackedEnum) {
        $value = $value->value;
    }

    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    $base = rtrim((string) config('app.url'), '/');

    return $base.'/'.ltrim($path, '/');
}

/** URL of a file in public/, with a version stamp for CSS and JS so browsers pick up changes. */
function asset(string $path): string
{
    $file = BASE_PATH.'/public/'.ltrim($path, '/');
    $version = preg_match('/\.(css|js|ico|png|svg)$/', $path) && is_file($file) ? '?v='.filemtime($file) : '';

    return url($path).$version;
}

/** URL of a named route: route('services.show', $service->slug), route('admin.appointments.index', ['status' => 'pending']). */
function route(string $name, array|string|int $params = []): string
{
    return App::router()->url($name, $params);
}

function signed_route(string $name, array|string|int $params = [], ?DateTimeInterface $expires = null): string
{
    return \App\Core\Url::signedRoute($name, $params, $expires);
}

/** Renders a template (see App\Core\View). */
function view(string $name, array $data = []): string
{
    return View::make($name, $data);
}

/** Renders a small template without layout: component('components/alert', ['type' => 'error', 'slot' => $html]). */
function component(string $name, array $data = []): string
{
    return View::make($name, $data);
}

function redirect(string $url): Response
{
    return Response::redirect($url);
}

function redirect_route(string $name, array|string|int $params = []): Response
{
    return Response::redirect(route($name, $params));
}

/** The page the user came from (same site only), or $fallback. */
function back_url(?string $fallback = null): string
{
    $referer = request()->header('Referer');
    $base = rtrim((string) config('app.url'), '/');
    if ($referer && (str_starts_with($referer, $base.'/') || $referer === $base)) {
        return $referer;
    }
    if ($referer && ($host = request()->header('Host')) && parse_url($referer, PHP_URL_HOST) === explode(':', $host)[0]) {
        return $referer;
    }

    return $fallback ?? url('/');
}

function back(): Response
{
    return Response::redirect(back_url());
}

function json_response(mixed $data, int $status = 200): Response
{
    return Response::json($data, $status);
}

/** Stops the request with an error page. */
function abort(int $status, string $message = ''): never
{
    throw new HttpException($status, $message);
}

function abort_if(bool $condition, int $status, string $message = ''): void
{
    if ($condition) {
        throw new HttpException($status, $message);
    }
}

function abort_unless(bool $condition, int $status, string $message = ''): void
{
    if (! $condition) {
        throw new HttpException($status, $message);
    }
}

function csrf_token(): string
{
    return session()->token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="'.e(csrf_token()).'">';
}

/** Hidden field for PATCH / PUT / DELETE forms. */
function method_field(string $method): string
{
    return '<input type="hidden" name="_method" value="'.e(strtoupper($method)).'">';
}

/** Value typed before a failed form submission, else $default. Dot notation for arrays. */
function old(?string $key = null, mixed $default = null): mixed
{
    $old = session()->getFlash('_old_input', []);
    if ($key === null) {
        return $old;
    }
    // A field submitted empty comes back empty, not as the default.
    $node = $old;
    foreach (explode('.', $key) as $segment) {
        if (! is_array($node) || ! array_key_exists($segment, $node)) {
            return $default;
        }
        $node = $node[$segment];
    }

    return $node;
}

/** Has a form just come back with errors (old input present)? */
function has_old_input(): bool
{
    return session()->getFlash('_old_input', []) !== [];
}

/** Validation errors from the previous request: errors() all, errors('email') messages for one field. */
function errors(?string $key = null): array
{
    $errors = session()->getFlash('errors', []);
    if ($key === null) {
        return $errors;
    }

    return $errors[$key] ?? [];
}

function error(string $key): ?string
{
    return errors($key)[0] ?? null;
}

function auth_user(): ?\App\Models\User
{
    return Auth::user();
}

/** Does the signed-in user have this permission? ('settings.access' = general or system settings.) */
function can(string $permission): bool
{
    $user = Auth::user();
    if (! $user) {
        return false;
    }
    if ($permission === 'settings.access') {
        return $user->hasPermission('settings.general') || $user->hasPermission('settings.system');
    }

    return $user->hasPermission($permission);
}

function settings(): \App\Services\Settings
{
    return app(\App\Services\Settings::class);
}

/**
 * Validates request input (or an array) and returns the validated data; on failure the user is sent back
 * with error messages and their input. See App\Core\Validator for the rules.
 */
function validate(Request|array $input, array $rules, array $messages = [], array $attributes = []): array
{
    $data = $input instanceof Request ? array_replace_recursive($input->all(), $input->files) : $input;

    return Validator::make($data, $rules, $messages, $attributes)->validate();
}

function data_get(mixed $target, string|int|null $key, mixed $default = null): mixed
{
    if ($key === null || $key === '') {
        return $target;
    }
    foreach (explode('.', (string) $key) as $segment) {
        if (is_array($target) && array_key_exists($segment, $target)) {
            $target = $target[$segment];
        } elseif (is_object($target) && isset($target->{$segment})) {
            $target = $target->{$segment};
        } else {
            return $default;
        }
    }

    return $target;
}

function data_set(array &$target, string $key, mixed $value): void
{
    $ref = &$target;
    foreach (explode('.', $key) as $segment) {
        if (! isset($ref[$segment]) || ! is_array($ref[$segment])) {
            $ref[$segment] ??= [];
        }
        $ref = &$ref[$segment];
    }
    $ref = $value;
}

function now(): \App\Core\Date
{
    return \App\Core\Date::now();
}

function today(): \App\Core\Date
{
    return \App\Core\Date::today();
}

/** Ghana cedis: money(150) → "GH₵ 150.00" */
function money(float|int|string|null $amount): string
{
    return 'GH₵ '.number_format((float) $amount, 2);
}

/** Is the given value "filled" (not null, not empty string, not empty array)? */
function filled(mixed $value): bool
{
    return ! Validator::isEmpty($value);
}

function blank(mixed $value): bool
{
    return Validator::isEmpty($value);
}

/** class="..." attribute helper: classes(['a', 'b' => $cond]) */
function classes(array $list): string
{
    $out = [];
    foreach ($list as $k => $v) {
        if (is_int($k)) {
            if ($v) {
                $out[] = $v;
            }
        } elseif ($v) {
            $out[] = $k;
        }
    }

    return e(implode(' ', $out));
}

/** SVG icon by name (views/components/icon.php). */
function icon(string $name, string $class = 'h-5 w-5', string $extra = ''): string
{
    return component('components/icon', ['name' => $name, 'class' => $class, 'extra' => $extra]);
}

/**
 * A royalty-free stock photo (config/media.php) for demo content without its own picture.
 * Picks from $group by $seed so the same item always gets the same photo.
 * Returns ['url' => ..., 'alt' => ..., 'srcset' => ...] or null when stock media is switched off.
 */
function stock_photo(string $group, int $seed = 0, int $width = 1200): ?array
{
    $list = config("media.photos.$group", []);
    if (! config('media.enabled') || $list === []) {
        return null;
    }
    [$path, $alt] = $list[abs($seed) % count($list)];
    $base = 'https://images.pexels.com/photos/'.$path.'?auto=compress&cs=tinysrgb&fit=crop';
    $srcset = implode(', ', array_map(fn ($w) => e($base.'&w='.$w).' '.$w.'w', [480, 800, 1200, 1800]));

    return ['url' => $base.'&w='.$width, 'alt' => $alt, 'srcset' => $srcset];
}

/**
 * Picture for a model field: the uploaded media-library image, else a stock photo, else a bundled placeholder.
 * @return array{url:string, alt:string, srcset:?string, stock:bool}
 */
function picture(?string $path, string $alt, string $stockGroup, int $seed = 0, string $placeholder = 'images/placeholder-frame.svg'): array
{
    if ($path && ($url = \App\Services\ImageUploader::url($path))) {
        return ['url' => $url, 'alt' => $alt, 'srcset' => null, 'stock' => false];
    }
    if ($s = stock_photo($stockGroup, $seed)) {
        return ['url' => $s['url'], 'alt' => $s['alt'], 'srcset' => $s['srcset'], 'stock' => true];
    }

    return ['url' => asset($placeholder), 'alt' => '', 'srcset' => null, 'stock' => false];
}

/** <img> tag for picture(): img_tag(picture(...), 'class', '(min-width: 1024px) 33vw, 100vw'). */
function img_tag(array $pic, string $class = '', string $sizes = '100vw', bool $lazy = true, string $extra = ''): string
{
    return '<img src="'.e($pic['url']).'"'.($pic['srcset'] ? ' srcset="'.$pic['srcset'].'" sizes="'.e($sizes).'"' : '')
        .' alt="'.e($pic['alt']).'" class="'.e($class).'"'.($lazy ? ' loading="lazy" decoding="async"' : ' fetchpriority="high"').($extra ? ' '.$extra : '').'>';
}
