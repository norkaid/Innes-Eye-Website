<?php

namespace App\Core;

class HttpResponse
{
    public function __construct(private int $status, private string $body) {}

    public function status(): int
    {
        return $this->status;
    }

    public function successful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    public function failed(): bool
    {
        return ! $this->successful();
    }

    public function body(): string
    {
        return $this->body;
    }

    /** Decoded JSON, or one value by dot path: json('data.status'). */
    public function json(?string $key = null, mixed $default = null): mixed
    {
        $data = json_decode($this->body, true);

        return $key === null ? $data : data_get($data, $key, $default);
    }
}
