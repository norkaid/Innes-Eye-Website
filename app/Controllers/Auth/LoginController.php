<?php

namespace App\Controllers\Auth;

use App\Core\Auth;
use App\Core\Date;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;

class LoginController
{
    public function create(Request $request): string
    {
        return view('auth/login');
    }

    public function store(Request $request): Response
    {
        $credentials = validate($request, [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Per-account throttle on top of the per-IP route limiter.
        $key = 'login:'.mb_strtolower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages(['email' => "Too many sign-in attempts. Please try again in {$seconds} seconds."]);
        }

        $user = Auth::validate($credentials['email'], (string) $request->input('password'));
        if (! $user || ! $user->is_active) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'These details do not match an active account.']);
        }

        RateLimiter::clear($key);
        Auth::login($user);   // new session id and CSRF token
        $user->forceFill(['last_login_at' => Date::now()])->save();

        $intended = session()->pull('url.intended');
        if ($user->isStaff()) {
            return redirect($intended ?: route('admin.dashboard'));
        }

        return redirect($intended ?: (config('innes.features.customer_accounts') ? route('account.index') : route('home')));
    }

    public function destroy(Request $request): Response
    {
        Auth::logout();   // clears the session and issues a new CSRF token

        return redirect_route('home')->with('success', 'You have been signed out.');
    }
}
