<?php

namespace App\Controllers\Public;

use App\Core\App;
use App\Core\Date;
use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Exceptions\PaymentGatewayException;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Service;
use App\Services\AppointmentService;
use App\Services\AvailabilityService;
use App\Services\PaymentService;
use App\Services\ShopService;
use App\Services\SmsService;
use App\Services\SpamCheck;

class AppointmentController
{
    public function __construct(private AvailabilityService $availability, private AppointmentService $appointments) {}

    public function create(Request $request): string
    {
        $branches = Branch::query()->active()->ordered()->get();
        $services = Service::query()->published()->ordered()->get();
        $shop = app(ShopService::class);
        $label = fn (array $c) => ['fee' => ShopService::money($c['fee']), 'deposit' => ShopService::money($c['deposit']), 'balance' => ShopService::money($c['balance']), 'percent' => $c['percent']];
        $charges = [];
        foreach ($services as $s) {
            $charges[$s->id] = $label($shop->appointmentCharges($s));
        }
        $charges['default'] = $label($shop->appointmentCharges(null));

        $published = array_map(fn ($s) => (int) $s->id, $services);
        $branchServices = [];
        foreach ($branches as $b) {
            $branchServices[$b->id] = array_values(array_intersect($b->serviceIds(), $published));
        }
        $preService = null;
        foreach ($services as $s) {
            if ($s->slug === $request->string('service')) {
                $preService = $s;
            }
        }
        $preBranch = null;
        foreach ($branches as $b) {
            if ($b->slug === $request->string('branch')) {
                $preBranch = $b;
            }
        }
        $user = auth_user()?->isCustomer() ? auth_user() : null;

        return view('public/appointments/create', [
            'branches' => $branches,
            'services' => $services,
            'branchServices' => $branchServices,
            'preService' => $preService,
            'preBranch' => $preBranch,
            'minDate' => $this->availability->earliestBookable()->toDateString(),
            'maxDate' => $this->availability->latestBookableDate()->toDateString(),
            'windowDays' => Date::today()->diffInDays($this->availability->latestBookableDate()),
            'user' => $user,
            'charges' => $charges,
            'depositsOn' => $shop->appointmentPaymentsEnabled() && $shop->appointmentCharges(null)['percent'] > 0,
            'smsAvailable' => app(SmsService::class)->enabled(),
        ]);
    }

    public function availability(Request $request): Response
    {
        $data = validate($request, [
            'branch' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);
        $branch = Branch::query()->active()->find((int) $data['branch']);
        if (! $branch) {
            return json_response(['slots' => [], 'message' => 'Please choose a branch.']);
        }
        $date = Date::parse($data['date']);
        if (! $this->availability->isBookableDate($branch, $date)) {
            return json_response(['slots' => [], 'message' => 'This branch is closed or not taking requests on that date. Please choose another date.']);
        }
        $slots = $this->availability->availableSlots($branch, $date);

        return json_response([
            'slots' => $slots,
            'message' => $slots ? '' : 'No times are available on this date. Please choose another date.',
        ]);
    }

    public function store(Request $request): Response
    {
        $data = $this->validatedAppointment($request);

        // A second tap on "Continue to pay deposit" (or a refresh) while the first request is still opening
        // Paystack used to create a duplicate request each time; the customer then paid one copy while staff
        // saw the others as unpaid. The same person asking for the same slot again re-uses their open request.
        // GET_LOCK serialises near-simultaneous submissions so both cannot pass the check at once.
        $lock = 'innes-book-'.sha1(implode('|', [$data['customer_email'], $data['branch_id'], $data['service_id'], $data['requested_date'], $data['requested_time']]));
        DB::scalar('SELECT GET_LOCK(?, 15)', [$lock]);
        try {
            $existing = $this->openDuplicate($data);
            $result = $existing
                ? ['appointment' => $existing, 'acknowledged' => true]
                : $this->appointments->createRequest($data, auth_user());
        } finally {
            DB::scalar('SELECT RELEASE_LOCK(?)', [$lock]);
        }

        // Only the reference is passed on – never the internal ID or customer details.
        $appointment = $result['appointment'];
        $payable = $appointment->canBePaid() && App::router()->has('appointments.pay');

        // The deposit is paid straight away on Paystack's page; the return page shows the request.
        if ($payable && class_exists(PaymentService::class)) {
            try {
                return redirect(app(PaymentService::class)->start($appointment));
            } catch (PaymentGatewayException $e) {
                session()->flash('error', 'Your request was saved, but the payment page could not be opened: '.$e->getMessage());
            }
        }

        return redirect_route('appointments.received')
            ->with('appointment_reference', $appointment->reference_code)
            ->with('appointment_acknowledged', $result['acknowledged'])
            ->with('appointment_payment', $payable ? ['url' => $appointment->paymentUrl(), 'amount' => (float) $appointment->amount_due] : null);
    }

    /** The same customer's still-open request for the same branch, service and time, made in the last 2 hours. */
    private function openDuplicate(array $data): ?Appointment
    {
        return Appointment::query()
            ->where('customer_email', $data['customer_email'])
            ->where('branch_id', (int) $data['branch_id'])
            ->where('service_id', (int) $data['service_id'])
            ->where('requested_date', $data['requested_date'])
            ->where('requested_time', $data['requested_time'].':00')
            ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])
            ->where('created_at', '>=', Date::now()->subHours(2)->toDateTimeString())
            ->orderByDesc('id')
            ->first();
    }

    public function received(Request $request): string
    {
        return view('public/appointments/received', [
            'reference' => session()->getFlash('appointment_reference'),
            'acknowledged' => (bool) session()->getFlash('appointment_acknowledged'),
            'payment' => session()->getFlash('appointment_payment'),
        ]);
    }

    /**
     * The booking form rules (Laravel's StoreAppointmentRequest): field rules, spam check, then
     * branch/service/date/slot checks. Returns only the fields a customer is allowed to supply.
     *
     * @return array<string,mixed>
     */
    private function validatedAppointment(Request $request): array
    {
        $input = $request->all();
        $input['customer_name'] = trim((string) ($input['customer_name'] ?? ''));
        $input['customer_email'] = strtolower(trim((string) ($input['customer_email'] ?? '')));
        $input['customer_phone'] = trim((string) ($input['customer_phone'] ?? ''));

        $data = validate($input, [
            'customer_name' => ['required', 'string', 'min:2', 'max:150'],
            'customer_email' => ['required', 'string', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9\s\-()]{7,20}$/'],
            'branch_id' => ['required', 'integer', fn ($v, $fail) => Branch::query()->active()->where('id', $v)->exists() || $fail('The selected :attribute is invalid.')],
            'service_id' => ['required', 'integer', fn ($v, $fail) => Service::query()->published()->where('id', $v)->exists() || $fail('The selected :attribute is invalid.')],
            'requested_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'requested_time' => ['required', 'date_format:H:i'],
            'customer_note' => ['nullable', 'string', 'max:500'],
            'notify_email' => ['boolean'],
            'notify_sms' => ['boolean'],
            'privacy_consent' => ['accepted'],
        ], [
            'customer_phone.regex' => 'Please enter a valid phone number, e.g. +233 24 000 0000.',
            'requested_date.after_or_equal' => 'Please choose a date in the future.',
            'requested_time.required' => 'Please choose one of the available times.',
            'privacy_consent.accepted' => 'Please confirm you agree to us using your details to handle this request.',
        ], [
            'customer_name' => 'name', 'customer_email' => 'email address', 'customer_phone' => 'phone number',
            'branch_id' => 'branch', 'service_id' => 'service', 'requested_date' => 'preferred date', 'requested_time' => 'preferred time',
            'customer_note' => 'note',
        ]);

        SpamCheck::verify($request);

        $branch = Branch::find((int) $data['branch_id']);
        $service = Service::find((int) $data['service_id']);
        if (! in_array((int) $service->id, $branch->serviceIds(), true)) {
            throw ValidationException::withMessages(['service_id' => 'This service is not offered at the selected branch. Please choose another service or branch.']);
        }
        $date = Date::parse($data['requested_date']);
        if (! $this->availability->isBookableDate($branch, $date)) {
            throw ValidationException::withMessages(['requested_date' => 'The branch is not taking requests for this date. Please choose another date.']);
        }
        if (! $this->availability->isSlotAvailable($branch, $date, $data['requested_time'])) {
            throw ValidationException::withMessages(['requested_time' => 'This time is no longer available. Please choose another time.']);
        }

        // Laravel's boolean($key, true): a missing field means yes, a sent one is read as a checkbox.
        $bool = fn (string $key) => array_key_exists($key, $input) ? filter_var($input[$key] ?? false, FILTER_VALIDATE_BOOL) : true;

        return array_intersect_key($data, array_flip(['customer_name', 'customer_email', 'customer_phone', 'branch_id', 'service_id', 'requested_date', 'requested_time', 'customer_note']))
            + [
                // Email is always available as a fallback if neither box is ticked.
                'notify_email' => $bool('notify_email') || ! $bool('notify_sms'),
                'notify_sms' => $bool('notify_sms'),
            ];
    }
}
