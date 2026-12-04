<?php

namespace App\Models;

use App\Core\Model;

class BranchOpeningHour extends Model
{
    protected static string $table = 'branch_opening_hours';

    protected static array $fillable = ['branch_id', 'day_of_week', 'opens_at', 'closes_at', 'is_closed'];

    protected static array $casts = ['is_closed' => 'bool', 'day_of_week' => 'int'];

    public function branch(): ?Branch
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function isOpen(): bool
    {
        return ! $this->is_closed && $this->opens_at && $this->closes_at;
    }

    public function dayName(): string
    {
        return Branch::DAYS[$this->day_of_week] ?? '';
    }

    public function display(): string
    {
        if (! $this->isOpen()) {
            return 'Closed';
        }

        return substr((string) $this->opens_at, 0, 5).' – '.substr((string) $this->closes_at, 0, 5);
    }
}
