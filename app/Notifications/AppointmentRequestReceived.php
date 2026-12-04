<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Services\MailMessage;
use App\Services\Notification;
use App\Services\ShopService;

/** Minimal acknowledgement – no medical details, no customer note. */
class AppointmentRequestReceived extends Notification
{
    public function __construct(public Appointment $appointment) {}

    public function toMail(): MailMessage
    {
        $name = settings()->get('business_name');

        $mail = (new MailMessage)
            ->subject("We received your appointment request ({$this->appointment->reference_code})")
            ->greeting('Thank you for your request')
            ->line("{$name} has received your appointment request. Your reference is **{$this->appointment->reference_code}**.")
            ->line('This is a request only – it is **not yet confirmed**. A member of our team will review it and contact you to confirm a time.');

        if ($this->appointment->canBePaid() && \App\Core\App::router()->has('appointments.pay')) {
            $mail->line('To secure your request, please pay the deposit of **'.ShopService::money($this->appointment->amount_due).'** online:')
                ->action('Pay deposit', $this->appointment->paymentUrl());
        }

        return $mail->line('Please do not reply with medical information by email.');
    }
}
