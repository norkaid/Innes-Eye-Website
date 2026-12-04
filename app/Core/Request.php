<?php

namespace App\Core;

/** The current HTTP request. */
class Request
{
    /** Set by the router: route name and parameters. */
    public ?string $routeName = null;

    /** @var array<string,string> */
    public array $routeParams = [];

    public function __construct(
        public string $method,
        public string $path,
        public array $query = [],
        public array $post = [],
        public array $files = [],
        public array $server = [],
        public array $cookies = [],
        public ?string $body = null,
    ) {
        $this->method = strtoupper($method);
        $this->path = '/'.trim(rawurldecode($path), '/');
        // Like Laravel: trim text input and turn empty strings into null (passwords are left as typed).
        $this->query = self::clean($this->query);
        $this->post = self::clean($this->post);
        // HTML forms send PATCH/PUT/DELETE as POST with a _method field.
        if ($this->method === 'POST' && isset($this->post['_method'])) {
            $spoofed = strtoupper((string) $this->post['_method']);
            if (in_array($spoofed, ['PUT', 'PATCH', 'DELETE'], true)) {
                $this->method = $spoofed;
            }
        }
    }

    public static function capture(): self
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        // Support running from a sub-folder (e.g. /~user/innes/public/index.php).
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        $base = rtrim(str_replace('\\', '/', dirname($script)), '/');
        if ($base !== '' && $base !== '.' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base)) ?: '/';
        }

        return new self(
            $_SERVER['REQUEST_METHOD'] ?? 'GET',
            $path,
            $_GET,
            $_POST,
            self::normaliseFiles($_FILES),
            $_SERVER,
            $_COOKIE,
            file_get_contents('php://input') ?: null,
        );
    }

    /** Input from the query string and body (body wins). Dot notation reaches nested arrays: input('hours.1.opens_at'). */
    public function input(?string $key = null, mixed $default = null): mixed
    {
        $all = $this->all();
        if ($key === null) {
            return $all;
        }

        return data_get($all, $key, $default);
    }

    /** @return array<string,mixed> */
    public function all(): array
    {
        $data = array_replace_recursive($this->query, $this->post, $this->jsonBody());
        unset($data['_token'], $data['_method']);

        return $data;
    }

    /** @return array<string,mixed> */
    public function only(string ...$keys): array
    {
        $out = [];
        foreach ($keys as $k) {
            $out[$k] = $this->input($k);
        }

        return $out;
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->query;
        }
        $value = $this->query[$key] ?? $default;

        return is_string($value) ? trim($value) : $value;
    }

    public function string(string $key, string $default = ''): string
    {
        $value = $this->input($key, $default);

        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function integer(string $key, int $default = 0): int
    {
        $value = $this->input($key);

        return is_numeric($value) ? (int) $value : $default;
    }

    /** Checkbox / "1" / "true" / "on" → true. */
    public function boolean(string $key): bool
    {
        return filter_var($this->input($key, false), FILTER_VALIDATE_BOOL);
    }

    public function has(string $key): bool
    {
        return data_get($this->all(), $key) !== null;
    }

    public function filled(string $key): bool
    {
        $v = $this->input($key);

        return ! ($v === null || (is_string($v) && trim($v) === '') || $v === []);
    }

    public function file(string $key): UploadedFile|array|null
    {
        return data_get($this->files, $key);
    }

    public function hasFile(string $key): bool
    {
        $f = $this->file($key);

        return $f instanceof UploadedFile ? $f->error !== UPLOAD_ERR_NO_FILE : (is_array($f) && $f !== []);
    }

    public function method(): string
    {
        return $this->method;
    }

    public function isMethod(string $method): bool
    {
        return $this->method === strtoupper($method);
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $key = 'HTTP_'.strtoupper(str_replace('-', '_', $name));
        if (in_array(strtoupper($name), ['CONTENT-TYPE', 'CONTENT-LENGTH'], true)) {
            $key = strtoupper(str_replace('-', '_', $name));
        }

        return $this->server[$key] ?? $default;
    }

    public function ip(): string
    {
        $remote = (string) ($this->server['REMOTE_ADDR'] ?? '127.0.0.1');
        if ($this->fromTrustedProxy() && ($forwarded = $this->header('X-Forwarded-For'))) {
            return trim(explode(',', $forwarded)[0]);
        }

        return $remote;
    }

    public function isSecure(): bool
    {
        if (! empty($this->server['HTTPS']) && strtolower((string) $this->server['HTTPS']) !== 'off') {
            return true;
        }

        return $this->fromTrustedProxy() && strtolower((string) $this->header('X-Forwarded-Proto')) === 'https';
    }

    private function fromTrustedProxy(): bool
    {
        $trusted = config('app.trusted_proxies');
        if (! $trusted) {
            return false;
        }
        if ($trusted === '*') {
            return true;
        }

        return in_array($this->server['REMOTE_ADDR'] ?? '', array_map('trim', explode(',', (string) $trusted)), true);
    }

    public function expectsJson(): bool
    {
        return str_contains((string) $this->header('Accept'), 'application/json') || $this->header('X-Requested-With') === 'XMLHttpRequest';
    }

    public function userAgent(): ?string
    {
        return $this->header('User-Agent');
    }

    /** Full URL of this request including the query string. */
    public function fullUrl(): string
    {
        $qs = $this->query ? '?'.http_build_query($this->query) : '';

        return url($this->path).$qs;
    }

    public function url(): string
    {
        return url($this->path);
    }

    /** routeIs('admin.appointments.*') */
    public function routeIs(string ...$patterns): bool
    {
        if ($this->routeName === null) {
            return false;
        }
        foreach ($patterns as $p) {
            if ($p === $this->routeName || (str_ends_with($p, '*') && str_starts_with($this->routeName, substr($p, 0, -1)))) {
                return true;
            }
        }

        return false;
    }

    public function route(string $param): ?string
    {
        return $this->routeParams[$param] ?? null;
    }

    private function jsonBody(): array
    {
        if ($this->body && str_contains((string) $this->header('Content-Type'), 'application/json')) {
            $data = json_decode($this->body, true);

            return is_array($data) ? $data : [];
        }

        return [];
    }

    private static function clean(array $input): array
    {
        foreach ($input as $key => $value) {
            if (is_array($value)) {
                $input[$key] = self::clean($value);
            } elseif (is_string($value) && ! in_array($key, ['password', 'password_confirmation', 'current_password', '_token'], true)) {
                $value = trim($value);
                $input[$key] = $value === '' ? null : $value;
            }
        }

        return $input;
    }

    /** Turns PHP's $_FILES layout into UploadedFile objects (nested arrays kept). */
    private static function normaliseFiles(array $files): array
    {
        $out = [];
        foreach ($files as $key => $f) {
            $out[$key] = is_array($f['name']) ? self::walk($f['name'], $f['type'], $f['tmp_name'], $f['error'], $f['size']) : new UploadedFile($f['tmp_name'], $f['name'], $f['type'], (int) $f['error'], (int) $f['size']);
        }

        return $out;
    }

    private static function walk(array $names, array $types, array $tmps, array $errors, array $sizes): array
    {
        $out = [];
        foreach ($names as $k => $name) {
            $out[$k] = is_array($name)
                ? self::walk($name, $types[$k], $tmps[$k], $errors[$k], $sizes[$k])
                : new UploadedFile($tmps[$k], $name, $types[$k], (int) $errors[$k], (int) $sizes[$k]);
        }

        return array_values(array_filter($out, fn ($f) => ! ($f instanceof UploadedFile) || $f->error !== UPLOAD_ERR_NO_FILE)) ?: [];
    }
}
