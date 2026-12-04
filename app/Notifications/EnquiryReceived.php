<?php

namespace App\Notifications;

use App\Models\Enquiry;
use App\Services\MailMessage;
use App\Services\Notification;

class EnquiryReceived extends Notification
{
    public function __construct(public Enquiry $enquiry) {}

    public function toMail(): MailMessage
    {
        $name = settings()->get('business_name');

        return (new MailMessage)
            ->subject('We received your message')
            ->line("Thank you for contacting {$name}. We have received your enquiry and a member of our team will respond.");
    }
}
