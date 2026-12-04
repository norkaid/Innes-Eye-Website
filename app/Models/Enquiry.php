<?php

namespace App\Models;

use App\Core\Model;
use App\Core\QueryBuilder;
use App\Enums\EnquiryStatus;

class Enquiry extends Model
{
    protected static string $table = 'enquiries';

    /** status, assigned_to, user_id and product_id are set explicitly, never from form input. */
    protected static array $fillable = ['name', 'email', 'phone', 'subject', 'message'];

    protected static array $casts = ['status' => EnquiryStatus::class, 'user_id' => 'int', 'product_id' => 'int', 'assigned_to' => 'int', 'created_at' => 'datetime', 'updated_at' => 'datetime'];

    public function user(): ?User
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function product(): ?Product
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function assignee(): ?User
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** Newest first. */
    public function notes(): QueryBuilder
    {
        return $this->hasMany(EnquiryNote::class, 'enquiry_id')->orderByDesc('id');
    }

    public static function scopeSearch(QueryBuilder $q, ?string $term): QueryBuilder
    {
        if (! $term) {
            return $q;
        }
        $like = '%'.$term.'%';

        return $q->where(fn (QueryBuilder $w) => $w->whereLike('name', $like)
            ->orWhereLike('email', $like)
            ->orWhereLike('subject', $like));
    }
}
