<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Core\Model;

/**
 * A Paystack transaction attempt. Status and amounts are written only by
 * PaymentService after the server has verified the transaction with Paystack.
 * payable_type is 'Order' or 'Appointment'.
 */
class Payment extends Model
{
    public const PENDING = 'pending';

    public const SUCCESS = 'success';

    public const FAILED = 'failed';

    public const ABANDONED = 'abandoned';

    protected static string $table = 'payments';

    /** Nothing is mass-assignable: use forceFill in PaymentService. */
    protected static array $fillable = [];

    protected static array $casts = ['amount_minor' => 'int', 'payable_id' => 'int', 'paid_at' => 'datetime', 'created_at' => 'datetime', 'updated_at' => 'datetime'];

    /** The order or appointment this payment is for. */
    public function payable(): (Payable&Model)|null
    {
        return match ($this->payable_type) {
            'Order' => Order::find($this->payable_id),
            'Appointment' => Appointment::find($this->payable_id),
            default => null,
        };
    }

    public static function typeFor(Payable $payable): string
    {
        return (new \ReflectionClass($payable))->getShortName();
    }

    public function amount(): float
    {
        return $this->amount_minor / 100;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::SUCCESS => 'Successful',
            self::FAILED => 'Failed',
            self::ABANDONED => 'Not completed',
            default => 'Started',
        };
    }

    public function channelLabel(): ?string
    {
        return $this->channel ? ucwords(str_replace('_', ' ', (string) $this->channel)) : null;
    }
}
