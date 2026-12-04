<?php

namespace App\Controllers\Auth;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;

class RegisterController
{
    public function create(Request $request): string
    {
        return view('auth/register');
    }

    public function store(Request $request): Response
    {
        $data = validate($request, [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s\-()]{7,20}$/'],
            'password' => ['required', 'confirmed', 'password'],
            'privacy_consent' => ['accepted'],
        ], [
            'privacy_consent.accepted' => 'Please confirm you agree to the privacy notice.',
        ]);

        // Only profile fields are taken from the form; the account type and status are set here.
        $user = new User(array_intersect_key($data, array_flip(['first_name', 'last_name', 'email', 'phone', 'password'])));
        $user->email = strtolower((string) $user->email);
        $user->account_type = User::TYPE_CUSTOMER;
        $user->is_active = true;
        $user->save();

        Auth::login($user);

        return redirect_route('account.index')->with('success', 'Welcome! Your account has been created.');
    }
}
