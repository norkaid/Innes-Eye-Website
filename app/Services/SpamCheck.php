<?php

namespace App\Services;

use App\Core\Crypt;
use App\Core\Request;
use App\Core\ValidationException;

/**
 * Basic spam protection for public forms (contact, booking, registration): a hidden honeypot field and a
 * minimum fill time (encrypted timestamp, so it cannot be forged). Combined with rate limiting.
 * Forms print component('components/form/honeypot'); controllers call SpamCheck::verify($request)
 * after validate(). Failures are reported under the "form" key.
 */
class SpamCheck
{
    public const MINIMUM_SECONDS = 3;

    public static function verify(Request $request): void
    {
        if (filled($request->input('website_url'))) {
            throw ValidationException::withMessages(['form' => 'Your submission could not be processed. Please try again.']);
        }
        $started = Crypt::decrypt((string) $request->input('form_started_at'));
        if (! is_int($started)) {
            throw ValidationException::withMessages(['form' => 'Your form session expired. Please refresh the page and try again.']);
        }
        if (time() - $started < self::MINIMUM_SECONDS) {
            throw ValidationException::withMessages(['form' => 'That was very quick! Please check your details and submit again.']);
        }
    }
}
