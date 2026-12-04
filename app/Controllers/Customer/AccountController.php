<?php

namespace App\Controllers\Customer;

use App\Core\Date;
use App\Core\Request;
use App\Core\Response;
use App\Models\AccountNotification;
use App\Models\Appointment;
use App\Models\Enquiry;
use App\Models\Order;

class AccountController
{
    public function index(Request $request): string
    {
        $user = auth_user();

        return view('customer/index', [
            'user' => $user,
            'upcoming' => Appointment::query()->where('user_id', $user->id)
                ->whereIn('status', ['pending', 'confirmed', 'reschedule_requested', 'reschedule_proposed'])
                ->orderBy('requested_date')->limit(5)->get(),
        ]);
    }

    public function edit(Request $request): string
    {
        return view('customer/profile', ['user' => auth_user()]);
    }

    public function update(Request $request): Response
    {
        $user = auth_user();
        $data = validate($request, [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s\-()]{7,20}$/'],
            'notify_email' => ['boolean'],
            'notify_sms' => ['boolean'],
        ]);
        $user->fill($data);   // fillable: names, email, phone only
        $user->notify_email = $request->boolean('notify_email');
        $user->notify_sms = $request->boolean('notify_sms');
        $user->save();

        return back()->with('success', 'Your details have been updated.');
    }

    public function password(Request $request): Response
    {
        validate($request, [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'password'],
        ]);
        auth_user()->forceFill(['password' => (string) $request->input('password')])->save();

        return back()->with('success', 'Your password has been changed.');
    }

    public function enquiries(Request $request): string
    {
        // Only the customer's own enquiries; staff-only notes are never loaded.
        $enquiries = Enquiry::query()->where('user_id', auth_user()->id)->latest()->orderByDesc('id')->paginate(10);

        return view('customer/enquiries', ['enquiries' => $enquiries]);
    }

    public function orders(Request $request): string
    {
        $orders = Order::query()->where('user_id', auth_user()->id)->latest()->orderByDesc('id')->paginate(10);

        return view('customer/orders', ['orders' => $orders]);
    }

    public function notifications(Request $request): string
    {
        $user = auth_user();
        $notifications = AccountNotification::query()->where('user_id', $user->id)->latest()->orderByDesc('id')->paginate(20);
        $view = view('customer/notifications', ['notifications' => $notifications]);
        // Seen now; still shown as new on this visit.
        AccountNotification::query()->where('user_id', $user->id)->whereNull('read_at')->update(['read_at' => Date::now()]);

        return $view;
    }
}
