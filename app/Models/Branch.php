<?php

namespace App\Models;

use App\Core\Model;
use App\Core\QueryBuilder;
use App\Models\Concerns\HasSlug;

class Branch extends Model
{
    use HasSlug;

    public const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    protected static string $table = 'branches';

    protected static bool $softDeletes = true;

    protected static array $fillable = ['name', 'slug', 'address', 'city', 'region', 'phone', 'email', 'map_url', 'description', 'image_path', 'is_active', 'display_order'];

    protected static array $casts = ['is_active' => 'bool', 'display_order' => 'int', 'created_at' => 'datetime', 'updated_at' => 'datetime', 'deleted_at' => 'datetime'];

    /** @return list<BranchOpeningHour> */
    public function openingHours(): QueryBuilder
    {
        return $this->hasMany(BranchOpeningHour::class, 'branch_id')->orderBy('day_of_week');
    }

    public function services(): QueryBuilder
    {
        return $this->belongsToMany(Service::class, 'branch_service', 'branch_id', 'service_id');
    }

    /** @param list<int> $serviceIds */
    public function syncServices(array $serviceIds): void
    {
        $this->syncPivot('branch_service', 'branch_id', 'service_id', $serviceIds);
        $this->unsetRelations();
    }

    /** @return list<int> */
    public function serviceIds(): array
    {
        return array_map('intval', \App\Core\DB::table('branch_service')->where('branch_id', $this->id)->pluck('service_id'));
    }

    public function appointments(): QueryBuilder
    {
        return $this->hasMany(Appointment::class, 'branch_id');
    }

    public static function scopeActive(QueryBuilder $q): QueryBuilder
    {
        return $q->where('is_active', 1);
    }

    public static function scopeOrdered(QueryBuilder $q): QueryBuilder
    {
        return $q->orderBy('display_order')->orderBy('name');
    }

    public function hoursFor(int $isoDay): ?BranchOpeningHour
    {
        foreach ($this->openingHours as $h) {
            if ((int) $h->day_of_week === $isoDay) {
                return $h;
            }
        }

        return null;
    }

    public function directionsUrl(): ?string
    {
        if ($this->map_url) {
            return $this->map_url;
        }
        if ($this->address && ! str_contains(strtoupper((string) $this->address), 'DEMO')) {
            return 'https://www.google.com/maps/search/?api=1&query='.urlencode($this->address.', '.$this->city.', Ghana');
        }

        return null;
    }

    protected function saving(): void
    {
        $this->fillSlug('name');
    }
}
