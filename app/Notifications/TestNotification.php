<?php

namespace App\Notifications;

use App\Services\MailMessage;
use App\Services\Notification;
use App\Services\Settings;

/** Sent from Admin → Settings → "Check customer notifications". */
class TestNotification extends Notification
{
    public function toMail(): MailMessage
    {
        return (new MailMessage)
            ->subject('Test email from '.app(Settings::class)->get('business_name'))
            ->line('This is a test. Customer email notifications are working.');
    }
}
