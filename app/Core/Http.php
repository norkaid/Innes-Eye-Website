<?php

namespace App\Core;

/**
 * Small HTTP client on cURL with a Laravel-like fluent API:
 *
 *   Http::withToken($key)->acceptJson()->timeout(20)->post('https://api.paystack.co/transaction/initialize', [...])
 *   Http::asForm()->withBasicAuth($sid, $token)->post($url, [...]);   Http::get($url, ['q' => 1]);
 *   $response->successful(); $response->json('data.status'); $response->status();
 *
 * Tests: Http::fake(['sms.arkesel.com/*' => ['status' => 'success']]) then Http::recorded() / Http::assertSent(fn ($req) => ...).
 */
class Http
{
    /** @var array<string,mixed>|null url pattern => array body | HttpResponse | callable(array $request): HttpResponse */
    private static ?array $fakes = null;

    /** @var list<array{method:string,url:string,headers:array,data:array,body:string}> */
    private static array $recorded = [];

    private string $baseUrl = '';

    private array $headers = [];

    private int $timeout = 15;

    private string $format = 'json';

    private int $retries = 0;

    private int $retryDelayMs = 0;

    public static function __callStatic(string $method, array $args): mixed
    {
        return (new self())->{$method}(...$args);
    }

    public function __call(string $method, array $args): mixed
    {
        $fn = '_'.$method;
        if (! method_exists($this, $fn)) {
            throw new \BadMethodCallException("Http::{$method}() does not exist.");
        }

        return $this->{$fn}(...$args);
    }

    private function _baseUrl(string $url): static
    {
        $this->baseUrl = rtrim($url, '/');

        return $this;
    }

    private function _withHeaders(array $headers): static
    {
        $this->headers = array_merge($this->headers, $headers);

        return $this;
    }

    private function _withToken(string $token): static
    {
        $this->headers['Authorization'] = 'Bearer '.$token;

        return $this;
    }

    private function _withBasicAuth(string $user, string $password): static
    {
        $this->headers['Authorization'] = 'Basic '.base64_encode($user.':'.$password);

        return $this;
    }

    private function _acceptJson(): static
    {
        $this->headers['Accept'] = 'application/json';

        return $this;
    }

    private function _asJson(): static
    {
        $this->format = 'json';

        return $this;
    }

    private function _asForm(): static
    {
        $this->format = 'form';

        return $this;
    }

    private function _timeout(int $seconds): static
    {
        $this->timeout = $seconds;

        return $this;
    }

    /** Retry on connection errors and 5xx responses. */
    private function _retry(int $times, int $sleepMs = 0): static
    {
        $this->retries = max(0, $times - 1);
        $this->retryDelayMs = $sleepMs;

        return $this;
    }

    private function _get(string $url, array $query = []): HttpResponse
    {
        return $this->send('GET', $url.($query ? (str_contains($url, '?') ? '&' : '?').http_build_query($query) : ''), []);
    }

    private function _post(string $url, array $data = []): HttpResponse
    {
        return $this->send('POST', $url, $data);
    }

    private function _put(string $url, array $data = []): HttpResponse
    {
        return $this->send('PUT', $url, $data);
    }

    private function send(string $method, string $url, array $data): HttpResponse
    {
        if ($this->baseUrl !== '' && ! preg_match('#^https?://#', $url)) {
            $url = $this->baseUrl.'/'.ltrim($url, '/');
        }
        $headers = $this->headers;
        $body = '';
        if ($method !== 'GET') {
            if ($this->format === 'form') {
                $body = http_build_query($data);
                $headers['Content-Type'] = 'application/x-www-form-urlencoded';
            } else {
                $body = (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $headers['Content-Type'] = 'application/json';
            }
        }
        $record = ['method' => $method, 'url' => $url, 'headers' => $headers, 'data' => $data, 'body' => $body];

        if (self::$fakes !== null) {
            self::$recorded[] = $record;

            return $this->fakeResponse($record);
        }

        $attempt = 0;
        while (true) {
            try {
                $response = $this->curl($method, $url, $headers, $body);
                if ($response->status() < 500 || $attempt >= $this->retries) {
                    return $response;
                }
            } catch (\RuntimeException $e) {
                if ($attempt >= $this->retries) {
                    throw $e;
                }
            }
            $attempt++;
            usleep($this->retryDelayMs * 1000);
        }
    }

    private function curl(string $method, string $url, array $headers, string $body): HttpResponse
    {
        $ch = curl_init($url);
        $lines = [];
        foreach ($headers as $k => $v) {
            $lines[] = $k.': '.$v;
        }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $lines,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => min(10, $this->timeout),
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        if ($method !== 'GET') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $result = curl_exec($ch);
        if ($result === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new \RuntimeException('Connection failed: '.$error);
        }
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        return new HttpResponse($status, (string) $result);
    }

    // ---------------------------------------------------------------- testing

    /** @param array<string,mixed> $fakes url pattern (with *) => response body array | HttpResponse | callable */
    public static function fake(array $fakes = []): void
    {
        self::$fakes = $fakes;
        self::$recorded = [];
    }

    public static function stopFaking(): void
    {
        self::$fakes = null;
        self::$recorded = [];
    }

    public static function response(array|string $body = [], int $status = 200): HttpResponse
    {
        return new HttpResponse($status, is_array($body) ? (string) json_encode($body) : $body);
    }

    /** @return list<array{method:string,url:string,headers:array,data:array,body:string}> */
    public static function recorded(): array
    {
        return self::$recorded;
    }

    public static function assertSent(callable $check): bool
    {
        foreach (self::$recorded as $r) {
            if ($check($r)) {
                return true;
            }
        }

        return false;
    }

    private function fakeResponse(array $record): HttpResponse
    {
        foreach (self::$fakes as $pattern => $response) {
            $regex = '#^(https?://)?'.str_replace('\*', '.*', preg_quote($pattern, '#')).'#';
            if ($pattern === '*' || preg_match($regex, $record['url'])) {
                return match (true) {
                    $response instanceof HttpResponse => $response,
                    is_callable($response) => $response($record),
                    default => self::response($response),
                };
            }
        }

        return self::response([]);
    }
}
