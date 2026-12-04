<?php

namespace App\Core;

use App\Models\User;

/** The signed-in user, kept in the session by id. */
class Auth
{
    private static ?User $user = null;

    private static bool $resolved = false;

    public static function user(): ?User
    {
        if (! self::$resolved) {
            self::$resolved = true;
            $id = session()->get('auth_user_id');
            self::$user = $id ? User::find((int) $id) : null;
            if ($id && ! self::$user) {
                session()->forget('auth_user_id');
            }
        }

        return self::$user;
    }

    public static function id(): ?int
    {
        return self::user()?->id;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function login(User $user): void
    {
        session()->regenerate();
        session()->put('auth_user_id', $user->id);
        self::$user = $user;
        self::$resolved = true;
    }

    public static function logout(): void
    {
        session()->invalidate();
        self::$user = null;
        self::$resolved = true;
    }

    /** Checks an email and password; returns the user without signing in. */
    public static function validate(string $email, string $password): ?User
    {
        $user = User::query()->where('email', mb_strtolower(trim($email)))->first();
        if (! $user || ! password_verify($password, (string) $user->getRaw('password'))) {
            // Spend similar time whether or not the account exists.
            if (! $user) {
                password_verify($password, '$2y$12$abcdefghijklmnopqrstuuJ0Xvq8oNQnKdyOE/bk7xIhK/X1uE8Hu');
            }

            return null;
        }
        if (password_needs_rehash((string) $user->getRaw('password'), PASSWORD_BCRYPT, ['cost' => 12])) {
            $user->forceFill(['password' => $password])->save();
        }

        return $user;
    }

    /** Forget the cached user (start of each request, tests). */
    public static function reset(): void
    {
        self::$user = null;
        self::$resolved = false;
    }

    /** Sign in as $user for the rest of this request (tests). */
    public static function setUser(?User $user): void
    {
        self::$user = $user;
        self::$resolved = true;
    }
}
