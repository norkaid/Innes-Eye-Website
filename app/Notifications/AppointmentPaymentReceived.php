<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\Payment;
use App\Services\MailMessage;
use App\Services\Notification;
use App\Services\ShopService;

/** Receipt for an appointment booking fee. The request itself still needs staff confirmation. */
class AppointmentPaymentReceived extends Notification
{
    public function __construct(public Appointment $appointment, public Payment $payment) {}

    public function toMail(): MailMessage
    {
        return (new MailMessage)
            ->subject("Deposit received ({$this->appointment->reference_code})")
            ->line('We have received your deposit of **'.ShopService::money($this->payment->amount())."** for appointment request **{$this->appointment->reference_code}**.")
            ->lineIf((bool) $this->appointment->balanceDue(), 'Balance to pay at the clinic: **'.ShopService::money($this->appointment->balanceDue()).'**.')
            ->line('Your appointment is **not yet confirmed**. Our team will contact you to confirm a time.')
            ->line("Payment reference: {$this->payment->reference}");
    }
}
