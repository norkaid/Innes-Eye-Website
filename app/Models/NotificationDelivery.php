<?php

namespace App\Models;

use App\Core\Model;

/** Outcome of one outbound email or SMS. No message bodies are stored. */
class NotificationDelivery extends Model
{
    protected static string $table = 'notification_deliveries';

    protected static ?string $updatedAt = null;

    protected static array $fillable = ['notification_type', 'channel', 'notifiable_type', 'notifiable_id', 'status', 'error'];

    protected static array $casts = ['created_at' => 'datetime'];
}
