<?php

namespace App\Models;

use App\Core\Model;
use App\Core\QueryBuilder;
use App\Models\Concerns\HasSlug;

class ArticleCategory extends Model
{
    use HasSlug;

    protected static string $table = 'article_categories';

    protected static array $fillable = ['name', 'slug'];

    protected static array $casts = ['created_at' => 'datetime', 'updated_at' => 'datetime'];

    public function articles(): QueryBuilder
    {
        return $this->hasMany(HealthArticle::class, 'article_category_id');
    }

    protected function saving(): void
    {
        $this->fillSlug('name');
    }
}
