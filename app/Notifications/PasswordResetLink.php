<?php

namespace App\Notifications;

use App\Services\MailMessage;
use App\Services\Notification;

/** Password reset email (replaces Laravel's ResetPassword notification, same wording). */
class PasswordResetLink extends Notification
{
    public function __construct(public string $token, public string $email) {}

    public function url(): string
    {
        return route('password.reset', ['token' => $this->token, 'email' => $this->email]);
    }

    public function toMail(): MailMessage
    {
        return (new MailMessage)
            ->subject('Reset Password Notification')
            ->line('You are receiving this email because we received a password reset request for your account.')
            ->action('Reset Password', $this->url())
            ->line('This password reset link will expire in '.\App\Controllers\Auth\PasswordResetController::EXPIRE_MINUTES.' minutes.')
            ->line('If you did not request a password reset, no further action is required.');
    }
}
