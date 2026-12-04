<?php

namespace App\Core;

/**
 * Session data with flash messages and the CSRF token.
 * On the web it uses PHP's native session (files in storage/sessions); tests use a plain array.
 */
class Session
{
    private array $data = [];

    private bool $native = false;

    public function startNative(): void
    {
        $this->native = true;
        $c = config('app.session');
        $path = BASE_PATH.'/storage/sessions';
        if (is_dir($path) && is_writable($path)) {
            session_save_path($path);
        }
        session_name((string) $c['cookie']);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.gc_maxlifetime', (string) ($c['lifetime_minutes'] * 60));
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => (bool) $c['secure_cookie'] || request()->isSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        $this->data = &$_SESSION;
        $this->age();
    }

    /** Use an in-memory array (tests, command line). */
    public function startArray(array &$store): void
    {
        $this->native = false;
        $this->data = &$store;
        $this->age();
    }

    /** Moves last request's flash data into view and expires idle sessions. */
    private function age(): void
    {
        $lifetime = (int) config('app.session.lifetime_minutes', 120) * 60;
        $last = $this->data['_last_activity'] ?? null;
        if ($last !== null && time() - (int) $last > $lifetime) {
            $this->data = [];
        }
        $this->data['_last_activity'] = time();
        $this->data['_flash_now'] = $this->data['_flash_next'] ?? [];
        $this->data['_flash_next'] = [];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function put(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function has(string $key): bool
    {
        return isset($this->data[$key]);
    }

    public function forget(string $key): void
    {
        unset($this->data[$key]);
    }

    /** Reads and removes a value. */
    public function pull(string $key, mixed $default = null): mixed
    {
        $value = $this->data[$key] ?? $default;
        unset($this->data[$key]);

        return $value;
    }

    /** Available on the next request only. */
    public function flash(string $key, mixed $value): void
    {
        $this->data['_flash_next'][$key] = $value;
    }

    /** Flash data from the previous request (or set during this one). */
    public function getFlash(string $key, mixed $default = null): mixed
    {
        return $this->data['_flash_next'][$key] ?? $this->data['_flash_now'][$key] ?? $default;
    }

    /** Flash data set during this request only (for the next request). */
    public function getNextFlash(string $key, mixed $default = null): mixed
    {
        return $this->data['_flash_next'][$key] ?? $default;
    }

    /** Keep this request's flash data for one more request. */
    public function reflash(): void
    {
        $this->data['_flash_next'] = ($this->data['_flash_now'] ?? []) + ($this->data['_flash_next'] ?? []);
    }

    public function token(): string
    {
        if (empty($this->data['_token'])) {
            $this->data['_token'] = bin2hex(random_bytes(20));
        }

        return $this->data['_token'];
    }

    public function regenerateToken(): void
    {
        $this->data['_token'] = bin2hex(random_bytes(20));
    }

    /** New session id (after signing in), keeping the data. */
    public function regenerate(): void
    {
        if ($this->native && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $this->regenerateToken();
    }

    /** Clears everything and starts a new session id (signing out). */
    public function invalidate(): void
    {
        foreach (array_keys($this->data) as $k) {
            unset($this->data[$k]);
        }
        if ($this->native && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $this->data['_last_activity'] = time();
        $this->data['_flash_now'] = [];
        $this->data['_flash_next'] = [];
        $this->regenerateToken();
    }

    public function all(): array
    {
        return $this->data;
    }
}
