<?php

namespace Tests;

use App\Core\Response;

/** A response with test assertions (chainable). */
class TestResponse
{
    public function __construct(public Response $response, private TestCase $test) {}

    public function content(): string
    {
        return $this->response->content;
    }

    public function status(): int
    {
        return $this->response->status;
    }

    public function header(string $name): ?string
    {
        return $this->response->headers[strtolower($name)] ?? null;
    }

    public function json(?string $key = null): mixed
    {
        $data = json_decode($this->response->content, true);

        return $key === null ? $data : data_get($data, $key);
    }

    public function assertStatus(int $status): static
    {
        $this->test->assertSame($status, $this->response->status, "Expected status {$status}, got {$this->response->status}.".$this->hint());

        return $this;
    }

    public function assertOk(): static
    {
        return $this->assertStatus(200);
    }

    public function assertNotFound(): static
    {
        return $this->assertStatus(404);
    }

    public function assertForbidden(): static
    {
        return $this->assertStatus(403);
    }

    /** Redirected (optionally to $uri: a full URL or a path; the query string is compared too when given). */
    public function assertRedirect(?string $uri = null): static
    {
        $this->test->assertTrue($this->response->isRedirect(), "Expected a redirect, got status {$this->response->status}.".$this->hint());
        if ($uri !== null) {
            $location = $this->response->headers['location'];
            $expected = str_starts_with($uri, 'http') ? $uri : url($uri);
            $actual = str_contains($uri, '?') ? $location : strtok($location, '?');
            $this->test->assertSame(rtrim($expected, '/'), rtrim((string) $actual, '/'), "Expected redirect to {$expected}, got {$location}.");
        }

        return $this;
    }

    public function assertRedirectContains(string $fragment): static
    {
        $this->test->assertTrue($this->response->isRedirect(), "Expected a redirect, got status {$this->response->status}.");
        $this->test->assertStringContainsString($fragment, $this->response->headers['location']);

        return $this;
    }

    /** Text is in the page (HTML-escaped like the templates print it, unless $escape is false). */
    public function assertSee(string $text, bool $escape = true): static
    {
        $this->test->assertStringContainsString($escape ? e($text) : $text, $this->response->content, "Expected to see \"{$text}\" in the response.".$this->hint());

        return $this;
    }

    public function assertDontSee(string $text, bool $escape = true): static
    {
        $this->test->assertStringNotContainsString($escape ? e($text) : $text, $this->response->content, "Did not expect to see \"{$text}\" in the response.");

        return $this;
    }

    /** Text appears in the page once tags are removed. */
    public function assertSeeText(string $text): static
    {
        $plain = html_entity_decode(strip_tags($this->response->content), ENT_QUOTES);
        $this->test->assertStringContainsString($text, (string) preg_replace('/\s+/', ' ', $plain), "Expected to see text \"{$text}\".");

        return $this;
    }

    public function assertSessionHasErrors(string|array $keys = []): static
    {
        $errors = $this->test->session()->getFlash('errors', []);
        $this->test->assertTrue($errors !== [], 'Expected validation errors, found none. Status '.$this->response->status.'.'.$this->hint());
        foreach ((array) $keys as $key) {
            $this->test->assertTrue(isset($errors[$key]), "Expected an error for [{$key}]. Errors: ".json_encode($errors));
        }

        return $this;
    }

    public function assertSessionHasNoErrors(): static
    {
        // Only errors flashed by this response count (not ones left over from the previous request).
        $errors = $this->test->session()->all()['_flash_next']['errors'] ?? [];
        $this->test->assertSame([], $errors, 'Unexpected validation errors: '.json_encode($errors));

        return $this;
    }

    public function assertSessionHas(string $key, mixed $value = null): static
    {
        $s = $this->test->session();
        $actual = $s->getFlash($key) ?? $s->get($key);
        $this->test->assertNotNull($actual, "Expected session key [{$key}].");
        if ($value !== null) {
            $this->test->assertEquals($value, $actual);
        }

        return $this;
    }

    public function assertJson(array $subset): static
    {
        $data = $this->json() ?? [];
        foreach ($subset as $k => $v) {
            $this->test->assertEquals($v, data_get($data, (string) $k), "JSON key [{$k}] mismatch.");
        }

        return $this;
    }

    public function assertHeader(string $name, ?string $value = null): static
    {
        $actual = $this->header($name);
        $this->test->assertNotNull($actual, "Expected header {$name}.");
        if ($value !== null) {
            $this->test->assertSame($value, $actual);
        }

        return $this;
    }

    private function hint(): string
    {
        $errors = $this->test->session()->getFlash('errors', []);
        $extra = $errors ? ' Errors: '.json_encode($errors) : '';
        if ($this->response->status >= 500) {
            $extra .= ' Body: '.mb_substr(strip_tags($this->response->content), 0, 600);
        }

        return $extra;
    }
}
