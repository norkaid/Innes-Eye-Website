<?php

namespace App\Models;

use App\Core\Model;

class AuditLog extends Model
{
    protected static string $table = 'audit_logs';

    protected static ?string $updatedAt = null;

    protected static array $fillable = ['user_id', 'action', 'entity_type', 'entity_id', 'metadata'];

    protected static array $casts = ['metadata' => 'json', 'created_at' => 'datetime'];

    public function user(): ?User
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function description(): string
    {
        return str_replace(['.', '_'], [' ', ' '], (string) $this->action);
    }
}
