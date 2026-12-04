<?php

namespace App\Models;

use App\Core\Model;
use App\Core\QueryBuilder;
use App\Models\Concerns\HasSlug;

/** A practitioner or staff profile shown on the About page. */
class TeamMember extends Model
{
    use HasSlug;

    protected static string $table = 'team_members';

    protected static array $fillable = ['name', 'slug', 'job_title', 'qualifications', 'bio', 'image_path', 'is_published', 'display_order'];

    protected static array $casts = ['is_published' => 'bool', 'display_order' => 'int', 'created_at' => 'datetime', 'updated_at' => 'datetime'];

    public static function scopePublished(QueryBuilder $query): QueryBuilder
    {
        return $query->where('is_published', 1);
    }

    public static function scopeOrdered(QueryBuilder $query): QueryBuilder
    {
        return $query->orderBy('display_order')->orderBy('name');
    }

    protected function saving(): void
    {
        $this->fillSlug('name');
    }
}
