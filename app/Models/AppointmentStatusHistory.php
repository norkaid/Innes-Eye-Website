<?php

namespace App\Models;

use App\Core\Model;
use App\Enums\AppointmentStatus;

class AppointmentStatusHistory extends Model
{
    protected static string $table = 'appointment_status_histories';

    protected static ?string $updatedAt = null;

    protected static array $fillable = ['appointment_id', 'old_status', 'new_status', 'changed_by', 'internal_note'];

    protected static array $casts = [
        'old_status' => AppointmentStatus::class,
        'new_status' => AppointmentStatus::class,
        'created_at' => 'datetime',
    ];

    public function appointment(): ?Appointment
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    public function changer(): ?User
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
