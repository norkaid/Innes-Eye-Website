<?php

namespace App\Core;

/** An HTTP response. Controllers return one (or a string, which becomes an HTML response). */
class Response
{
    /** @var array<string,string> */
    public array $headers = [];

    /** Streams a file instead of $content when set. */
    public ?string $filePath = null;

    public function __construct(public string $content = '', public int $status = 200, array $headers = [])
    {
        $this->headers = array_change_key_case($headers + ['Content-Type' => 'text/html; charset=UTF-8'], CASE_LOWER);
    }

    public static function html(string $html, int $status = 200): self
    {
        return new self($html, $status);
    }

    public static function json(mixed $data, int $status = 200): self
    {
        return new self((string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $status, ['Content-Type' => 'application/json']);
    }

    public static function redirect(string $url, int $status = 302): self
    {
        return new self('', $status, ['Location' => url($url)]);
    }

    /** Sends $content as a file download. */
    public static function download(string $content, string $filename, string $mime = 'application/octet-stream'): self
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename);

        return new self($content, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="'.$safe.'"',
            'Content-Length' => (string) strlen($content),
        ]);
    }

    public function header(string $name, string $value): self
    {
        $this->headers[strtolower($name)] = $value;

        return $this;
    }

    // ---------------------------------------------------------------- redirect helpers

    /** Flash a message for the next request: ->with('success', 'Saved.') */
    public function with(string $key, mixed $value): self
    {
        session()->flash($key, $value);

        return $this;
    }

    /** @param array<string,string|list<string>> $errors */
    public function withErrors(array $errors): self
    {
        $current = session()->getNextFlash('errors', []);
        foreach ($errors as $field => $messages) {
            $current[$field] = array_merge($current[$field] ?? [], (array) $messages);
        }
        session()->flash('errors', $current);

        return $this;
    }

    public function withInput(?array $input = null): self
    {
        $input ??= request()->all();
        // Never keep passwords or files in the session.
        $input = array_filter($input, fn ($k) => ! in_array($k, ['password', 'password_confirmation', 'current_password'], true), ARRAY_FILTER_USE_KEY);
        session()->flash('_old_input', self::stripFiles($input));

        return $this;
    }

    private static function stripFiles(array $input): array
    {
        foreach ($input as $k => $v) {
            if ($v instanceof UploadedFile) {
                unset($input[$k]);
            } elseif (is_array($v)) {
                $input[$k] = self::stripFiles($v);
            }
        }

        return $input;
    }

    public function isRedirect(): bool
    {
        return $this->status >= 300 && $this->status < 400 && isset($this->headers['location']);
    }

    public function send(): void
    {
        if (! headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $name => $value) {
                header(ucwords($name, '-').': '.$value);
            }
        }
        echo $this->content;
    }
}
