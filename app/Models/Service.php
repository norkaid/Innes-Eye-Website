<?php

namespace App\Models;

use App\Core\Model;
use App\Core\QueryBuilder;
use App\Models\Concerns\HasSlug;

class Service extends Model
{
    use HasSlug;

    protected static string $table = 'services';

    protected static bool $softDeletes = true;

    protected static array $fillable = ['name', 'slug', 'short_description', 'description', 'preparation', 'booking_fee', 'image_path', 'is_published', 'display_order'];

    protected static array $casts = ['is_published' => 'bool', 'display_order' => 'int', 'booking_fee' => 'decimal', 'created_at' => 'datetime', 'updated_at' => 'datetime', 'deleted_at' => 'datetime'];

    public function branches(): QueryBuilder
    {
        return $this->belongsToMany(Branch::class, 'branch_service', 'service_id', 'branch_id');
    }

    /** @param list<int> $branchIds */
    public function syncBranches(array $branchIds): void
    {
        $this->syncPivot('branch_service', 'service_id', 'branch_id', $branchIds);
        $this->unsetRelations();
    }

    /** @return list<int> */
    public function branchIds(): array
    {
        return array_map('intval', \App\Core\DB::table('branch_service')->where('service_id', $this->id)->pluck('branch_id'));
    }

    public function appointments(): QueryBuilder
    {
        return $this->hasMany(Appointment::class, 'service_id');
    }

    public static function scopePublished(QueryBuilder $q): QueryBuilder
    {
        return $q->where('is_published', 1);
    }

    public static function scopeOrdered(QueryBuilder $q): QueryBuilder
    {
        return $q->orderBy('display_order')->orderBy('name');
    }

    protected function saving(): void
    {
        $this->fillSlug('name');
    }
}
