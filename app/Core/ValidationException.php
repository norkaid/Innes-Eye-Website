<?php

namespace App\Core;

/** Thrown by validate(): the app redirects back with errors and old input (or returns JSON 422). */
class ValidationException extends \RuntimeException
{
    /** @param array<string,list<string>> $errors */
    public function __construct(public array $errors, public ?string $redirectTo = null)
    {
        parent::__construct('The given data was invalid.');
    }

    /** Throw a single-field error from anywhere (services, controllers). */
    public static function withMessages(array $messages): self
    {
        return new self(array_map(fn ($m) => (array) $m, $messages));
    }
}
