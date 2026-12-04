<?php

namespace App\Controllers\Admin;

use App\Core\Date;
use App\Core\Request;
use App\Enums\AppointmentStatus;
use App\Enums\EnquiryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Service;

/** Every figure is calculated from real records, and only shown to roles allowed to see it. */
class DashboardController
{
    public function __invoke(Request $request): string
    {
        $user = auth_user();
        $data = ['stats' => []];

        if ($user->hasPermission('appointments.view')) {
            // Requests still waiting for their deposit are counted separately: they cannot be confirmed yet.
            $data['stats']['pending'] = Appointment::query()->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::RescheduleRequested->value])
                ->where('payment_status', '!=', PaymentStatus::Unpaid->value)->count();
            $data['stats']['awaiting_deposit'] = Appointment::query()->where('status', AppointmentStatus::Pending->value)->where('payment_status', PaymentStatus::Unpaid->value)->count();
            $data['stats']['confirmed_upcoming'] = Appointment::query()->where('status', AppointmentStatus::Confirmed->value)->where('confirmed_start_at', '>=', Date::now())->count();
            $data['todays'] = Appointment::query()->where('status', AppointmentStatus::Confirmed->value)
                ->whereBetween('confirmed_start_at', [Date::today(), Date::today()->endOfDay()])->orderBy('confirmed_start_at')->get();
            $data['awaiting'] = Appointment::query()
                ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::RescheduleRequested->value])
                ->where('payment_status', '!=', PaymentStatus::Unpaid->value)
                ->oldest()->limit(6)->get();
        }
        if ($user->hasPermission('enquiries.view')) {
            $data['stats']['new_enquiries'] = Enquiry::query()->where('status', EnquiryStatus::New->value)->count();
            $data['recentEnquiries'] = Enquiry::query()->latest()->limit(5)->get();
        }
        if ($user->hasPermission('orders.view')) {
            $data['stats']['orders_to_prepare'] = Order::query()->whereIn('status', [OrderStatus::Paid->value, OrderStatus::Processing->value])->count();
        }
        if ($user->hasPermission('payments.view')) {
            $data['stats']['paid_this_month'] = Payment::query()->where('status', Payment::SUCCESS)->where('paid_at', '>=', Date::now()->startOfMonth())->sum('amount_minor') / 100;
        }
        if ($user->hasPermission('services.manage')) {
            $data['stats']['services'] = Service::query()->published()->count();
        }
        if ($user->hasPermission('products.manage')) {
            $data['stats']['products'] = Product::query()->where('is_published', true)->count();
        }
        if ($user->hasPermission('audit.view')) {
            $data['activity'] = AuditLog::query()->latest('id')->limit(8)->get();
        }

        return view('admin/dashboard', $data);
    }
}
