<?php

namespace App\Controllers\Customer;

use App\Core\Date;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Models\Appointment;
use App\Models\User;
use App\Services\AppointmentService;
use App\Services\AvailabilityService;

/**
 * A customer's own appointment requests. Ownership rules (Laravel's AppointmentPolicy):
 * only the account that made the request; anyone else gets a 404 so references are not revealed.
 */
class AppointmentController
{
    public function __construct(private AppointmentService $service, private AvailabilityService $availability) {}

    public function index(Request $request): string
    {
        $appointments = Appointment::query()->where('user_id', auth_user()->id)->latest()->orderByDesc('id')->paginate(10);

        return view('customer/appointments/index', ['appointments' => $appointments]);
    }

    public function show(Request $request, string $reference): string
    {
        $appointment = $this->owned($reference);

        return view('customer/appointments/show', [
            'appointment' => $appointment,
            'beforeCutoff' => $this->service->beforeCutoff($appointment),
            'minDate' => $this->availability->earliestBookable()->toDateString(),
            'maxDate' => $this->availability->latestBookableDate()->toDateString(),
        ]);
    }

    public function cancel(Request $request, string $reference): Response
    {
        $appointment = $this->owned($reference);
        abort_unless($appointment->status->customerCanCancel(), 403, 'This appointment can no longer be cancelled online.');
        $this->service->customerCancel($appointment, auth_user());

        return redirect_route('account.appointments.show', $appointment->reference_code)->with('success', 'Your appointment request has been cancelled.');
    }

    public function reschedule(Request $request, string $reference): Response
    {
        $appointment = $this->owned($reference);
        abort_unless($appointment->status->customerCanRequestReschedule(), 403, 'This appointment can no longer be rescheduled online.');
        $data = validate($request, [
            'requested_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'requested_time' => ['required', 'date_format:H:i'],
        ]);

        $date = Date::parse($data['requested_date']);
        if (! $appointment->branch || ! $this->availability->isSlotAvailable($appointment->branch, $date, $data['requested_time'], $appointment->id)) {
            throw ValidationException::withMessages(['requested_time' => 'That time is not available. Please choose another available time.']);
        }

        $this->service->customerRequestReschedule($appointment, $data, auth_user());

        return redirect_route('account.appointments.show', $appointment->reference_code)
            ->with('success', 'Your reschedule request has been sent. The clinic will confirm the new time.');
    }

    private function owned(string $reference): Appointment
    {
        $appointment = Appointment::findByReference($reference);
        if (! $appointment || ! self::owns(auth_user(), $appointment)) {
            abort(404);
        }

        return $appointment;
    }

    private static function owns(?User $user, Appointment $appointment): bool
    {
        return $user !== null && $user->isCustomer() && $user->is_active && $appointment->user_id !== null && $appointment->user_id === $user->id;
    }
}
