<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Core\Date;
use App\Core\Model;
use App\Core\QueryBuilder;
use App\Core\Str;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;

/**
 * A shop order. Prices and totals are copied from the database when the order is
 * placed; status and payment fields are never mass-assignable.
 */
class Order extends Model implements Payable
{
    public const REFERENCE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    protected static string $table = 'innes_orders';

    protected static array $fillable = ['customer_name', 'customer_email', 'customer_phone', 'fulfilment', 'pickup_branch_id', 'delivery_address', 'customer_note'];

    protected static array $casts = [
        'user_id' => 'int',
        'pickup_branch_id' => 'int',
        'handled_by' => 'int',
        'subtotal' => 'decimal',
        'delivery_fee' => 'decimal',
        'total' => 'decimal',
        'status' => OrderStatus::class,
        'payment_status' => PaymentStatus::class,
        'paid_at' => 'datetime',
        'stock_issue' => 'bool',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public static function newReference(): string
    {
        do {
            $ref = 'ORD-'.Str::random(8, self::REFERENCE_ALPHABET);
        } while (static::query()->where('reference', $ref)->exists());

        return $ref;
    }

    public static function findByReference(string $reference): ?self
    {
        return self::query()->where('reference', $reference)->first();
    }

    public function items(): QueryBuilder
    {
        return $this->hasMany(OrderItem::class, 'order_id')->orderBy('id');
    }

    /** Newest first. */
    public function payments(): QueryBuilder
    {
        return Payment::query()->where('payable_type', 'Order')->where('payable_id', $this->id)->latest();
    }

    public function user(): ?User
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pickupBranch(): ?Branch
    {
        return $this->belongsTo(Branch::class, 'pickup_branch_id');
    }

    public function handler(): ?User
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public static function scopeSearch(QueryBuilder $q, ?string $term): QueryBuilder
    {
        if (! $term) {
            return $q;
        }
        $like = '%'.$term.'%';

        return $q->where(fn (QueryBuilder $w) => $w->whereLike('reference', $like)
            ->orWhereLike('customer_name', $like)
            ->orWhereLike('customer_email', $like)
            ->orWhereLike('customer_phone', $like));
    }

    /** Link to the order page that works without signing in (signed, cannot be guessed). */
    public function publicUrl(): string
    {
        return signed_route('shop.orders.show', $this->reference);
    }

    public function isAwaitingPayment(): bool
    {
        return $this->status === OrderStatus::PendingPayment && $this->payment_status === PaymentStatus::Unpaid;
    }

    public function amountDueMinor(): int
    {
        return $this->isAwaitingPayment() ? (int) round((float) $this->total * 100) : 0;
    }

    public function paymentEmail(): string
    {
        return (string) $this->customer_email;
    }

    public function paymentDescription(): string
    {
        return 'Order '.$this->reference;
    }

    public function markPaid(Payment $payment): void
    {
        $this->payment_status = PaymentStatus::Paid;
        $this->status = OrderStatus::Paid;
        $this->paid_at = $payment->paid_at ?? Date::now();
        // Take the items out of stock. Never below zero: a shortfall is flagged for staff.
        foreach ($this->items()->get() as $item) {
            $product = $item->product_id ? Product::query()->withTrashed()->lockForUpdate()->find($item->product_id) : null;
            if ($product && $product->stock_quantity !== null) {
                if ($product->stock_quantity < $item->quantity) {
                    $this->stock_issue = true;
                }
                $product->stock_quantity = max(0, $product->stock_quantity - $item->quantity);
                $product->save();
            }
        }
        $this->save();
    }

    public function paymentReturnUrl(): string
    {
        return $this->publicUrl();
    }

    public function fulfilmentLabel(): string
    {
        return $this->fulfilment === 'delivery' ? 'Delivery' : 'Pickup at '.($this->pickupBranch?->name ?? 'branch');
    }

    public function shortSummary(): string
    {
        return Str::limit(implode(', ', array_map(fn ($i) => $i->quantity.' × '.$i->product_name, $this->items)), 120);
    }
}
