<?php

namespace App\Controllers\Admin;

use App\Core\Date;
use App\Core\Request;
use App\Core\Response;
use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Service;
use App\Services\AppointmentService;
use App\Services\AuditLogger;
use App\Services\AvailabilityService;

/** Appointment requests. URLs use the reference code. Routes require appointments.view (+ appointments.manage to change). */
class AppointmentController
{
    public function __construct(
        private AppointmentService $service,
        private AvailabilityService $availability,
        private AuditLogger $audit,
    ) {}

    public function index(Request $request): string
    {
        $filters = validate($request->query, [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'enum:'.AppointmentStatus::class],
            'branch' => ['nullable', 'integer'],
            'service' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'payment' => ['nullable', 'enum:'.PaymentStatus::class],
        ]);

        $appointments = Appointment::query()
            ->search($filters['q'] ?? null)
            ->status($filters['status'] ?? null)
            ->when($filters['branch'] ?? null, fn ($q, $v) => $q->where('branch_id', (int) $v))
            ->when($filters['service'] ?? null, fn ($q, $v) => $q->where('service_id', (int) $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('requested_date', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('requested_date', '<=', $v))
            ->when($filters['payment'] ?? null, fn ($q, $v) => $q->where('payment_status', $v))
            ->orderByRaw("CASE WHEN status IN ('pending','reschedule_requested') THEN 0 ELSE 1 END")
            ->orderBy('requested_date')
            ->paginate(20);

        return view('admin/appointments/index', [
            'appointments' => $appointments,
            'filters' => $filters,
            'branches' => Branch::query()->withTrashed()->ordered()->pluck('name', 'id'),
            'services' => Service::query()->withTrashed()->ordered()->pluck('name', 'id'),
        ]);
    }

    public function show(Request $request, string $reference): string
    {
        $appointment = $this->find($reference);
        $date = $request->filled('date') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->input('date')) && Date::tryParse((string) $request->input('date'))
            ? Date::parse((string) $request->input('date'))
            : ($appointment->proposed_start_at ?? $appointment->requested_date);
        $slots = $appointment->branch ? $this->availability->availableSlots($appointment->branch, Date::parse($date->format('Y-m-d')), $appointment->id) : [];

        return view('admin/appointments/show', [
            'appointment' => $appointment,
            'transitions' => $appointment->status->staffTransitions(),
            'slotDate' => $date->format('Y-m-d'),
            'slots' => $slots,
        ]);
    }

    public function update(Request $request, string $reference): Response
    {
        $appointment = $this->find($reference);
        $needsTime = in_array($request->input('status'), ['confirmed', 'reschedule_proposed'], true);
        $data = validate($request, [
            'status' => ['required', 'enum:'.AppointmentStatus::class],
            'start_date' => array_merge(['nullable', 'date_format:Y-m-d'], $needsTime ? ['required'] : []),
            'start_time' => array_merge(['nullable', 'date_format:H:i'], $needsTime ? ['required'] : []),
            'note' => ['nullable', 'string', 'max:1000'],
            'notify' => ['nullable', 'boolean'],
        ]);
        $data['notify'] = $request->boolean('notify');

        $updated = $this->service->changeStatus($appointment, $data, auth_user());

        return redirect_route('admin.appointments.show', $updated->reference_code)->with('success', 'Status updated to "'.$updated->status->label().'".');
    }

    public function note(Request $request, string $reference): Response
    {
        $appointment = $this->find($reference);
        $data = validate($request, ['staff_note' => ['nullable', 'string', 'max:5000']]);
        $this->service->updateStaffNote($appointment, $data['staff_note'] ?? null, auth_user());

        return back()->with('success', 'Internal note saved.');
    }

    /** Records that the booking fee was returned (the refund itself is made in the Paystack dashboard). */
    public function refund(Request $request, string $reference): Response
    {
        $appointment = $this->find($reference);
        abort_unless($appointment->payment_status === PaymentStatus::Paid, 422);
        $appointment->payment_status = PaymentStatus::Refunded;
        $appointment->save();
        $this->audit->log('appointment.refund_recorded', $appointment, ['reference' => $appointment->reference_code]);

        return back()->with('success', 'Refund recorded.');
    }

    /** The customer paid the deposit in person (cash or mobile money at the branch). */
    public function recordDeposit(Request $request, string $reference): Response
    {
        $appointment = $this->find($reference);
        abort_unless($appointment->payment_status === PaymentStatus::Unpaid, 422);
        $appointment->payment_status = PaymentStatus::Paid;
        $appointment->paid_at = Date::now();
        $appointment->save();
        $this->audit->log('appointment.deposit_recorded', $appointment, ['reference' => $appointment->reference_code, 'amount' => (string) $appointment->amount_due]);

        return back()->with('success', 'Deposit recorded as paid at the branch. You can now confirm the request.');
    }

    private function find(string $reference): Appointment
    {
        return Appointment::findByReference($reference) ?? abort(404);
    }
}
