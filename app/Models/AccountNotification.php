<?php

namespace App\Models;

use App\Core\Model;
use App\Core\Str;

/** A short update shown on a signed-in customer's Notifications page. */
class AccountNotification extends Model
{
    protected static string $table = 'account_notifications';

    protected static array $fillable = ['user_id', 'title', 'body', 'url'];

    protected static array $casts = ['read_at' => 'datetime', 'created_at' => 'datetime', 'updated_at' => 'datetime'];

    public static function send(User $user, string $title, string $body, ?string $url = null): self
    {
        return self::create(['user_id' => $user->id, 'title' => $title, 'body' => $body, 'url' => $url]);
    }

    public function user(): ?User
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
