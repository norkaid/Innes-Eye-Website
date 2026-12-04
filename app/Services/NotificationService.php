<?php

namespace App\Services;

use App\Core\Log;
use App\Core\Model;
use App\Models\NotificationDelivery;

/**
 * Single entry point for outbound email and SMS. Delivery outcomes are recorded in notification_deliveries
 * and returned, so the UI never claims a message was sent when it was not.
 */
class NotificationService
{
    public function __construct(private Settings $settings, private SmsService $sms, private Mailer $mailer) {}

    public function customerSmsEnabled(): bool
    {
        return $this->sms->enabled() && $this->settings->bool('notify_customer_sms');
    }

    /** Sends a text message to a customer. Returns true only if it was handed to a real SMS provider. */
    public function smsToCustomer(string $phone, string $type, string $message, ?Model $subject = null): bool
    {
        if (! $this->customerSmsEnabled()) {
            $this->record($type, 'sms', $subject, 'skipped', 'Customer SMS switched off or SMS_DRIVER not set');

            return false;
        }
        try {
            $result = $this->sms->send($phone, $message);
            $this->record($type, 'sms', $subject, $result === 'logged' ? 'logged' : 'sent', $result === 'logged' ? 'SMS_DRIVER=log: written to storage/logs/app.log, not delivered' : null);

            return $result === 'sent';
        } catch (\Throwable $e) {
            Log::warning('SMS delivery failed', ['type' => $type, 'error' => $e->getMessage()]);
            $this->record($type, 'sms', $subject, 'failed', mb_substr($e->getMessage(), 0, 480));

            return false;
        }
    }

    public function mailConfigured(): bool
    {
        return $this->mailer->configured();
    }

    public function customerEmailsEnabled(): bool
    {
        return $this->mailConfigured() && $this->settings->bool('notify_customer_emails');
    }

    /** Send to a customer email address. Returns true only if the message was really sent. */
    public function toCustomer(string $email, Notification $notification, ?Model $subject = null): bool
    {
        if (! $this->customerEmailsEnabled()) {
            $this->record($notification->type(), 'mail', $subject, 'skipped', 'Customer email notifications disabled or not configured');

            return false;
        }

        return $this->deliver($email, $notification, $subject);
    }

    public function toStaff(Notification $notification, ?Model $subject = null): bool
    {
        $address = $this->settings->get('notify_staff_email');
        if (! $address || ! $this->mailConfigured()) {
            $this->record($notification->type(), 'mail', $subject, 'skipped', 'No staff notification address configured');

            return false;
        }

        return $this->deliver((string) $address, $notification, $subject);
    }

    /** Sends any email (e.g. password reset links) and records the outcome. */
    public function deliver(string $email, Notification $notification, ?Model $subject = null): bool
    {
        try {
            $result = $this->mailer->send($email, $notification->toMail());
            // With MAIL_MAILER=log the email is only written to the log file: never claim it was sent.
            $logged = $result === 'logged';
            $this->record($notification->type(), 'mail', $subject, $logged ? 'logged' : 'sent', $logged ? 'MAIL_MAILER=log: written to storage/logs/app.log, not delivered' : null);

            return ! $logged;
        } catch (\Throwable $e) {
            Log::warning('Notification delivery failed', ['type' => $notification->type(), 'error' => $e->getMessage()]);
            $this->record($notification->type(), 'mail', $subject, 'failed', mb_substr($e->getMessage(), 0, 480));

            return false;
        }
    }

    private function record(string $type, string $channel, ?Model $subject, string $status, ?string $error = null): void
    {
        NotificationDelivery::create([
            'notification_type' => $type,
            'channel' => $channel,
            'notifiable_type' => $subject ? (new \ReflectionClass($subject))->getShortName() : null,
            'notifiable_id' => $subject?->getKey(),
            'status' => $status,
            'error' => $error,
        ]);
    }
}
