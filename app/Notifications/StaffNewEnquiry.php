<?php

namespace App\Notifications;

use App\Models\Enquiry;
use App\Services\MailMessage;
use App\Services\Notification;

class StaffNewEnquiry extends Notification
{
    public function __construct(public Enquiry $enquiry) {}

    public function toMail(): MailMessage
    {
        return (new MailMessage)
            ->subject('New website enquiry')
            ->line('A new enquiry was submitted through the website.')
            ->action('Review in dashboard', route('admin.enquiries.show', $this->enquiry->id));
    }
}
