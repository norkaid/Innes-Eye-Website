<?php

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Services\AuditLogger;

/** Lets any staff member change their own password. */
class ProfileController
{
    public function __construct(private AuditLogger $audit) {}

    public function edit(Request $request): string
    {
        return view('admin/profile');
    }

    public function update(Request $request): Response
    {
        validate($request, [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'password'],
        ]);
        $user = auth_user();
        $user->forceFill(['password' => $request->input('password')])->save();
        $this->audit->log('staff.password_changed', $user);

        return back()->with('success', 'Your password has been changed.');
    }
}
