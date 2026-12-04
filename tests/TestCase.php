<?php

namespace Tests;

use App\Core\App;
use App\Core\Auth;
use App\Core\Config;
use App\Core\Container;
use App\Core\Crypt;
use App\Core\Date;
use App\Core\DB;
use App\Core\Http;
use App\Core\Request;
use App\Core\Session;
use App\Models\User;
use Database\Seeds\RoleSeeder;
use Tests\Support\Factory;

/**
 * Base class for tests (run with: php bin/test). Each test runs inside a database transaction that is
 * rolled back afterwards, with the roles seeded, email kept in memory (MAIL_MAILER=array) and a fresh session.
 *
 *   $this->get('/services')->assertOk()->assertSee('Eye examination');
 *   $this->actingAs(Factory::staff('receptionist'))->patch('/admin/appointments/5', [...])->assertRedirect();
 *   $this->post('/contact', [...])->assertSessionHasErrors(['email']);
 *   $this->assertDatabaseHas('enquiries', ['email' => 'a@example.com']);
 */
abstract class TestCase
{
    public int $assertions = 0;

    private array $sessionStore = [];

    private bool $followRedirects = false;

    /** @var array<string,string> */
    private array $defaultHeaders = [];

    public function setUp(): void
    {
        Container::flush();
        Http::stopFaking();
        Date::setTestNow(null);
        Config::set('mail.mailer', 'array');
        Config::set('services.sms.driver', 'log');
        // No outside stock photos in tests: pages fall back to the bundled placeholders.
        Config::set('media.enabled', false);
        $this->sessionStore = [];
        $session = new Session();
        $session->startArray($this->sessionStore);
        App::setSession($session);
        App::setRequest(new Request('GET', '/', server: ['REMOTE_ADDR' => '127.0.0.1']));
        Auth::reset();
        DB::beginTestTransaction();
        (new RoleSeeder())->run();
    }

    public function tearDown(): void
    {
        DB::rollbackTestTransaction();
        Date::setTestNow(null);
        Http::stopFaking();
        Auth::reset();
    }

    // ---------------------------------------------------------------- requests

    public function get(string $uri, array $headers = []): TestResponse
    {
        return $this->call('GET', $uri, [], $headers);
    }

    public function getJson(string $uri): TestResponse
    {
        return $this->call('GET', $uri, [], ['Accept' => 'application/json']);
    }

    public function post(string $uri, array $data = [], array $headers = []): TestResponse
    {
        return $this->call('POST', $uri, $data, $headers);
    }

    public function patch(string $uri, array $data = [], array $headers = []): TestResponse
    {
        return $this->call('POST', $uri, ['_method' => 'PATCH'] + $data, $headers);
    }

    public function put(string $uri, array $data = [], array $headers = []): TestResponse
    {
        return $this->call('POST', $uri, ['_method' => 'PUT'] + $data, $headers);
    }

    public function delete(string $uri, array $data = [], array $headers = []): TestResponse
    {
        return $this->call('POST', $uri, ['_method' => 'DELETE'] + $data, $headers);
    }

    /** Next request follows redirects and returns the final page. */
    public function followingRedirects(): static
    {
        $this->followRedirects = true;

        return $this;
    }

    public function withHeaders(array $headers): static
    {
        $this->defaultHeaders = array_merge($this->defaultHeaders, $headers);

        return $this;
    }

    /** Sign in as $user for the following requests. */
    public function actingAs(User $user): static
    {
        App::session()->put('auth_user_id', $user->id);
        Auth::reset();

        return $this;
    }

    /**
     * Sends a request through the whole application. Data may include UploadedFile objects (see fakeImage()).
     * POST forms get the session's CSRF token automatically unless '_token' is given.
     */
    public function call(string $method, string $uri, array $data = [], array $headers = [], ?string $rawBody = null): TestResponse
    {
        $parts = parse_url($uri);
        $path = $parts['path'] ?? '/';
        if (str_starts_with($uri, 'http')) {
            $base = parse_url((string) config('app.url'), PHP_URL_PATH) ?? '';
            $path = substr($path, strlen(rtrim($base, '/'))) ?: '/';
        }
        parse_str($parts['query'] ?? '', $query);
        $server = ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'localhost', 'REQUEST_METHOD' => $method];
        foreach (array_merge($this->defaultHeaders, $headers) as $k => $v) {
            $key = strtoupper(str_replace('-', '_', $k));
            $server[in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true) ? $key : 'HTTP_'.$key] = $v;
        }
        $files = [];
        $post = [];
        if ($method !== 'GET') {
            [$post, $files] = $this->splitFiles($data);
            if (! array_key_exists('_token', $post)) {
                $post['_token'] = App::session()->token();
            }
        } else {
            $query = array_merge($query, $data);
        }
        $request = new Request($method, $path, $query, $post, $files, $server, [], $rawBody);
        App::session()->startArray($this->sessionStore);
        $response = App::handle($request);
        $result = new TestResponse($response, $this);

        if ($this->followRedirects) {
            $hops = 0;
            while ($response->isRedirect() && $hops++ < 5) {
                $request = new Request('GET', (string) parse_url($response->headers['location'], PHP_URL_PATH), $this->queryOf($response->headers['location']), [], [], $server);
                App::session()->startArray($this->sessionStore);
                $response = App::handle($request);
            }
            $this->followRedirects = false;
            $result = new TestResponse($response, $this);
        }

        return $result;
    }

    private function queryOf(string $url): array
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);

        return $q;
    }

    private function splitFiles(array $data): array
    {
        $post = [];
        $files = [];
        foreach ($data as $k => $v) {
            if ($v instanceof \App\Core\UploadedFile) {
                $files[$k] = $v;
            } elseif (is_array($v)) {
                [$p, $f] = $this->splitFiles($v);
                if ($p !== []) {
                    $post[$k] = $p;
                }
                if ($f !== []) {
                    $files[$k] = $f;
                }
            } else {
                $post[$k] = is_bool($v) ? ($v ? '1' : '0') : (is_null($v) ? '' : (string) $v);
            }
        }

        return [$post, $files];
    }

    /** Session data visible to the next request (flash messages, errors). */
    public function session(): Session
    {
        return App::session();
    }

    // ---------------------------------------------------------------- helpers

    /** Valid hidden spam-protection fields for public forms. */
    protected function spamFields(): array
    {
        return ['form_started_at' => Crypt::encrypt(time() - 60), 'website_url' => ''];
    }

    protected function staff(string $role = 'administrator'): User
    {
        return Factory::staff($role);
    }

    /** Freeze time on a known Monday morning so slot calculations are deterministic. */
    protected function freezeMonday(): Date
    {
        $now = Date::parse('2026-03-02 09:00:00');
        Date::setTestNow($now);

        return $now;
    }

    protected function travelTo(\DateTimeInterface $date): void
    {
        Date::setTestNow($date);
    }

    /** A real image file for upload tests. */
    protected function fakeImage(string $name = 'photo.jpg', int $width = 800, int $height = 600, string $type = 'jpeg'): \App\Core\UploadedFile
    {
        $img = imagecreatetruecolor($width, $height);
        imagefill($img, 0, 0, imagecolorallocate($img, 22, 140, 140));
        $path = tempnam(sys_get_temp_dir(), 'img');
        match ($type) {
            'png' => imagepng($img, $path),
            'webp' => imagewebp($img, $path),
            default => imagejpeg($img, $path, 85),
        };
        imagedestroy($img);

        return new \App\Core\UploadedFile($path, $name, 'image/'.$type, UPLOAD_ERR_OK, (int) filesize($path), true);
    }

    protected function fakeFile(string $name, string $contents, string $mime = 'application/octet-stream'): \App\Core\UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, $contents);

        return new \App\Core\UploadedFile($path, $name, $mime, UPLOAD_ERR_OK, strlen($contents), true);
    }

    /** Emails "sent" during this test (MAIL_MAILER=array). @return list<array{to:string,subject:string,html:string,text:string}> */
    protected function sentMail(): array
    {
        return app(\App\Services\Mailer::class)->sent;
    }

    // ---------------------------------------------------------------- assertions

    public function assertTrue(mixed $value, string $message = ''): void
    {
        $this->assertions++;
        if ($value !== true) {
            throw new AssertionFailed($message ?: 'Failed asserting that '.var_export($value, true).' is true.');
        }
    }

    public function assertFalse(mixed $value, string $message = ''): void
    {
        $this->assertions++;
        if ($value !== false) {
            throw new AssertionFailed($message ?: 'Failed asserting that '.var_export($value, true).' is false.');
        }
    }

    public function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        $this->assertions++;
        if ($expected !== $actual) {
            throw new AssertionFailed($message ?: 'Failed asserting that '.self::export($actual).' is identical to '.self::export($expected).'.');
        }
    }

    public function assertEquals(mixed $expected, mixed $actual, string $message = ''): void
    {
        $this->assertions++;
        if ($expected != $actual) {
            throw new AssertionFailed($message ?: 'Failed asserting that '.self::export($actual).' equals '.self::export($expected).'.');
        }
    }

    public function assertNotSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        $this->assertions++;
        if ($expected === $actual) {
            throw new AssertionFailed($message ?: 'Failed asserting that two values are not identical: '.self::export($actual));
        }
    }

    public function assertNull(mixed $value, string $message = ''): void
    {
        $this->assertSame(null, $value, $message);
    }

    public function assertNotNull(mixed $value, string $message = ''): void
    {
        $this->assertions++;
        if ($value === null) {
            throw new AssertionFailed($message ?: 'Failed asserting that a value is not null.');
        }
    }

    public function assertCount(int $expected, \Countable|array $haystack, string $message = ''): void
    {
        $this->assertSame($expected, count($haystack), $message ?: "Failed asserting that the count is {$expected} (it is ".count($haystack).').');
    }

    public function assertContains(mixed $needle, iterable $haystack, string $message = ''): void
    {
        $this->assertions++;
        foreach ($haystack as $item) {
            if ($item === $needle) {
                return;
            }
        }
        throw new AssertionFailed($message ?: 'Failed asserting that the list contains '.self::export($needle).'.');
    }

    public function assertNotContains(mixed $needle, iterable $haystack, string $message = ''): void
    {
        $this->assertions++;
        foreach ($haystack as $item) {
            if ($item === $needle) {
                throw new AssertionFailed($message ?: 'Failed asserting that the list does not contain '.self::export($needle).'.');
            }
        }
    }

    public function assertStringContainsString(string $needle, string $haystack, string $message = ''): void
    {
        $this->assertions++;
        if (! str_contains($haystack, $needle)) {
            throw new AssertionFailed($message ?: "Failed asserting that the text contains \"{$needle}\".");
        }
    }

    public function assertStringNotContainsString(string $needle, string $haystack, string $message = ''): void
    {
        $this->assertions++;
        if (str_contains($haystack, $needle)) {
            throw new AssertionFailed($message ?: "Failed asserting that the text does not contain \"{$needle}\".");
        }
    }

    public function assertDatabaseHas(string $table, array $where): void
    {
        $this->assertions++;
        if (! DB::table($table)->where($where)->exists()) {
            throw new AssertionFailed("Failed asserting that table [{$table}] has a row matching ".json_encode($where).'.');
        }
    }

    public function assertDatabaseMissing(string $table, array $where): void
    {
        $this->assertions++;
        if (DB::table($table)->where($where)->exists()) {
            throw new AssertionFailed("Failed asserting that table [{$table}] has no row matching ".json_encode($where).'.');
        }
    }

    public function assertDatabaseCount(string $table, int $count): void
    {
        $actual = DB::table($table)->count();
        $this->assertSame($count, $actual, "Failed asserting that table [{$table}] has {$count} rows (it has {$actual}).");
    }

    public function fail(string $message): never
    {
        throw new AssertionFailed($message);
    }

    /** Expect $callback to throw $class. */
    public function assertThrows(callable $callback, string $class = \Throwable::class): void
    {
        $this->assertions++;
        try {
            $callback();
        } catch (\Throwable $e) {
            if ($e instanceof $class) {
                return;
            }
            throw new AssertionFailed('Expected '.$class.', got '.get_class($e).': '.$e->getMessage());
        }
        throw new AssertionFailed('Expected '.$class.' to be thrown.');
    }

    public static function export(mixed $v): string
    {
        if ($v instanceof \BackedEnum) {
            return get_class($v).'::'.$v->name;
        }
        if (is_object($v)) {
            return get_class($v);
        }

        return var_export($v, true);
    }
}
