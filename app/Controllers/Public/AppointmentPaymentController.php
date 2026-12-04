<?php

namespace App\Controllers\Public;

use App\Core\Request;
use App\Core\Response;
use App\Exceptions\PaymentGatewayException;
use App\Models\Appointment;
use App\Services\PaymentService;

/** Booking-fee payment for one appointment request, reached through a signed link. */
class AppointmentPaymentController
{
    public function show(Request $request, string $appointment): string
    {
        return view('public/appointments/pay', ['appointment' => $this->find($appointment)]);
    }

    public function pay(Request $request, string $appointment): Response
    {
        $appointment = $this->find($appointment);
        if (! $appointment->canBePaid()) {
            return redirect($appointment->paymentUrl());
        }

        try {
            return redirect(app(PaymentService::class)->start($appointment));
        } catch (PaymentGatewayException $e) {
            return redirect($appointment->paymentUrl())->with('error', $e->getMessage());
        }
    }

    private function find(string $reference): Appointment
    {
        return Appointment::query()->where('reference_code', $reference)->firstOrFail();
    }
}
