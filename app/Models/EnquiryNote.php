<?php

namespace App\Models;

use App\Core\Model;

class EnquiryNote extends Model
{
    protected static string $table = 'enquiry_notes';

    protected static array $fillable = ['enquiry_id', 'user_id', 'note'];

    protected static array $casts = ['created_at' => 'datetime', 'updated_at' => 'datetime'];

    public function enquiry(): ?Enquiry
    {
        return $this->belongsTo(Enquiry::class, 'enquiry_id');
    }

    public function author(): ?User
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
