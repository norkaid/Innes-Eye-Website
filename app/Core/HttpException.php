<?php

namespace App\Core;

/** Stops the request with an HTTP error page (404, 403, 419, 429 ...). */
class HttpException extends \RuntimeException
{
    /** @param array<string,string> $headers */
    public function __construct(public int $status, string $message = '', public array $headers = [])
    {
        parent::__construct($message ?: (self::TEXTS[$status] ?? 'Error'), $status);
    }

    public const TEXTS = [
        400 => 'Bad request',
        401 => 'Please sign in',
        403 => 'You do not have access to this page',
        404 => 'Page not found',
        405 => 'Method not allowed',
        413 => 'The upload was too large',
        419 => 'This page has expired',
        429 => 'Too many requests',
        500 => 'Something went wrong',
        503 => 'Service unavailable',
    ];
}
