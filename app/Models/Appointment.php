<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Core\Date;
use App\Core\Model;
use App\Core\QueryBuilder;
use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;

/**
 * An appointment request. Status, staff notes and handling fields are deliberately NOT fillable so that
 * public input can never set them. They are written only by AppointmentService.
 */
class Appointment extends Model implements Payable
{
    protected static string $table = 'appointments';

    protected static array $fillable = [
        'branch_id', 'service_id', 'customer_name', 'customer_email', 'customer_phone',
        'requested_date', 'requested_time', 'customer_note', 'notify_email', 'notify_sms',
    ];

    /** Staff-only note: never included in toArray() / JSON. */
    protected static array $hidden = ['staff_note'];

    protected static array $casts = [
        'user_id' => 'int',
        'branch_id' => 'int',
        'service_id' => 'int',
        'handled_by' => 'int',
        'requested_date' => 'date',
        'proposed_start_at' => 'datetime',
        'confirmed_start_at' => 'datetime',
        'confirmed_end_at' => 'datetime',
        'status_updated_at' => 'datetime',
        'status' => AppointmentStatus::class,
        'payment_status' => PaymentStatus::class,
        'amount_due' => 'decimal',
        'consultation_fee' => 'decimal',
        'deposit_percent' => 'int',
        'notify_email' => 'bool',
        'notify_sms' => 'bool',
        'paid_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public static function findByReference(string $reference): ?self
    {
        return self::query()->where('reference_code', $reference)->first();
    }

    public function user(): ?User
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function branch(): ?Branch
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function service(): ?Service
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function handler(): ?User
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /** Newest first. */
    public function histories(): QueryBuilder
    {
        return $this->hasMany(AppointmentStatusHistory::class, 'appointment_id')->orderByDesc('id');
    }

    /** Newest first. */
    public function payments(): QueryBuilder
    {
        return Payment::query()->where('payable_type', 'Appointment')->where('payable_id', $this->id)->latest();
    }

    /** Preferred start (date + time, or start of day if no time). */
    public function requestedStart(): Date
    {
        return Date::parse($this->requested_date->format('Y-m-d').' '.($this->requested_time ?? '00:00:00'));
    }

    /** The relevant start time for cut-off rules: confirmed time, else the requested time. */
    public function effectiveStart(): Date
    {
        return $this->confirmed_start_at ?? $this->requestedStart();
    }

    public static function scopeStatus(QueryBuilder $q, ?string $status): QueryBuilder
    {
        return $status ? $q->where('status', $status) : $q;
    }

    public static function scopeSearch(QueryBuilder $q, ?string $term): QueryBuilder
    {
        if (! $term) {
            return $q;
        }
        $like = '%'.$term.'%';

        return $q->where(fn (QueryBuilder $w) => $w->whereLike('reference_code', $like)
            ->orWhereLike('customer_name', $like)
            ->orWhereLike('customer_email', $like)
            ->orWhereLike('customer_phone', $like));
    }

    /** Payment is possible while the fee is unpaid and the request is still open. */
    public function canBePaid(): bool
    {
        return $this->payment_status === PaymentStatus::Unpaid && $this->status instanceof AppointmentStatus && $this->status->isOpen() && (float) $this->amount_due > 0;
    }

    /** Link to the payment page that works without signing in (signed, cannot be guessed). */
    public function paymentUrl(): string
    {
        return signed_route('appointments.pay', $this->reference_code);
    }

    public function amountDueMinor(): int
    {
        return $this->canBePaid() ? (int) round((float) $this->amount_due * 100) : 0;
    }

    public function paymentEmail(): string
    {
        return (string) $this->customer_email;
    }

    public function paymentDescription(): string
    {
        return 'Appointment deposit '.$this->reference_code;
    }

    /** Amount still to pay at the clinic after the deposit. */
    public function balanceDue(): ?float
    {
        if (! $this->consultation_fee) {
            return null;
        }

        return round((float) $this->consultation_fee - ($this->payment_status === PaymentStatus::Paid ? (float) $this->amount_due : 0), 2);
    }

    public function markPaid(Payment $payment): void
    {
        $this->payment_status = PaymentStatus::Paid;
        $this->paid_at = $payment->paid_at ?? Date::now();
        $this->save();
    }

    public function paymentReturnUrl(): string
    {
        return $this->paymentUrl();
    }
}
