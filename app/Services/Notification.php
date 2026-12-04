<?php

namespace App\Services;

/** An email notification (see app/Notifications). */
abstract class Notification
{
    abstract public function toMail(): MailMessage;

    /** Short name stored in notification_deliveries, e.g. "AppointmentStatusChanged". */
    public function type(): string
    {
        return (new \ReflectionClass($this))->getShortName();
    }
}
