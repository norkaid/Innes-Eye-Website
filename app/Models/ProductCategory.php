<?php

namespace App\Models;

use App\Core\Model;
use App\Core\QueryBuilder;
use App\Models\Concerns\HasSlug;

class ProductCategory extends Model
{
    use HasSlug;

    protected static string $table = 'product_categories';

    protected static array $fillable = ['name', 'slug', 'description', 'is_active', 'display_order'];

    protected static array $casts = ['is_active' => 'bool', 'display_order' => 'int', 'created_at' => 'datetime', 'updated_at' => 'datetime'];

    public function products(): QueryBuilder
    {
        return $this->hasMany(Product::class, 'product_category_id');
    }

    public static function scopeActive(QueryBuilder $q): QueryBuilder
    {
        return $q->where('is_active', 1);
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
