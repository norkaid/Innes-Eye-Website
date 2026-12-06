<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\MailMessage;
use App\Services\Notification;
use App\Services\Settings;

class OrderStatusChanged extends Notification
{
    public function __construct(public Order $order) {}

    public function toMail(): MailMessage
    {
        $o = $this->order;

        return (new MailMessage())
            ->subject("Order {$o->reference}: ".$o->status->label())
            ->line((string) self::text($o, (string) app(Settings::class)->get('business_name')))
            ->action('View your order', $o->publicUrl());
    }

    /** Short message used for email, SMS and the account page. */
    public static function text(Order $o, string $business): ?string
    {
        return match ($o->status) {
            OrderStatus::Processing => "{$business}: we are preparing your order {$o->reference}. We will text you again when it is "
                .($o->fulfilment === 'delivery' ? 'on its way.' : 'ready to collect.'),
            OrderStatus::ReadyForPickup => "{$business}: your order {$o->reference} is ready to collect at ".($o->pickupBranch?->name ?? 'the branch').'.',
            OrderStatus::OutForDelivery => "{$business}: your order {$o->reference} is on its way to you.",
            OrderStatus::Completed => "{$business}: your order {$o->reference} is complete. Thank you!",
            OrderStatus::Cancelled => "{$business}: your order {$o->reference} has been cancelled. Please contact us if you have questions.",
            default => null,
        };
    }
}
