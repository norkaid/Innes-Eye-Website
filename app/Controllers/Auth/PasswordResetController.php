<?php

namespace App\Controllers\Auth;

use App\Core\Date;
use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;
use App\Notifications\PasswordResetLink;
use App\Services\NotificationService;

/**
 * Password reset by emailed link (replaces Laravel's password broker): a random token is emailed and only
 * its hash is stored in password_reset_tokens. Links expire after 60 minutes; a new link for the same
 * address is sent at most once a minute.
 */
class PasswordResetController
{
    public const EXPIRE_MINUTES = 60;

    public const THROTTLE_SECONDS = 60;

    public function request(Request $request): string
    {
        return view('auth/forgot-password');
    }

    public function email(Request $request): Response
    {
        $data = validate($request, ['email' => ['required', 'email']]);

        // Same response whether or not the account exists, to avoid revealing registered emails.
        $user = User::query()->where('email', mb_strtolower($data['email']))->first();
        if ($user && ! $this->recentlyCreated($user->email)) {
            $token = bin2hex(random_bytes(32));
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => self::hash($token), 'created_at' => Date::now()]);
            app(NotificationService::class)->deliver($user->email, new PasswordResetLink($token, $user->email), $user);
        }

        return back()->with('success', 'If an account exists for that email address, we have sent a password reset link.');
    }

    public function edit(Request $request, string $token): string
    {
        return view('auth/reset-password', ['token' => $token, 'email' => $request->string('email')]);
    }

    public function update(Request $request): Response
    {
        $data = validate($request, [
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', 'password'],
        ]);

        $email = mb_strtolower($data['email']);
        $user = User::query()->where('email', $email)->first();
        $row = DB::table('password_reset_tokens')->where('email', $email)->first();
        $valid = $user && $row
            && hash_equals((string) $row->token, self::hash((string) $data['token']))
            && Date::parse((string) $row->created_at)->addMinutes(self::EXPIRE_MINUTES) > Date::now();

        if (! $valid) {
            return back()->withInput(['email' => $data['email']])->withErrors(['email' => 'This password reset token is invalid.']);
        }

        $user->forceFill(['password' => (string) $request->input('password')])->save();
        DB::table('password_reset_tokens')->where('email', $email)->delete();

        return redirect_route('login')->with('success', 'Your password has been reset. You can now sign in.');
    }

    private function recentlyCreated(string $email): bool
    {
        $created = DB::table('password_reset_tokens')->where('email', $email)->value('created_at');

        return $created !== null && Date::parse((string) $created)->getTimestamp() + self::THROTTLE_SECONDS > Date::now()->getTimestamp();
    }

    private static function hash(string $token): string
    {
        return hash_hmac('sha256', $token, \App\Core\Crypt::key());
    }
}
