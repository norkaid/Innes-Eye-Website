<?php

namespace App\Models;

use App\Core\Date;
use App\Core\Markdown;
use App\Core\Model;
use App\Core\QueryBuilder;
use App\Enums\ArticleStatus;
use App\Models\Concerns\HasSlug;

class HealthArticle extends Model
{
    use HasSlug;

    protected static string $table = 'health_articles';

    protected static bool $softDeletes = true;

    /** status, published_at and author_id are set explicitly by the admin controller. */
    protected static array $fillable = ['article_category_id', 'title', 'slug', 'excerpt', 'body', 'featured_image_path', 'author_display_name'];

    protected static array $casts = [
        'article_category_id' => 'int',
        'author_id' => 'int',
        'status' => ArticleStatus::class,
        'published_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function category(): ?ArticleCategory
    {
        return $this->belongsTo(ArticleCategory::class, 'article_category_id');
    }

    public function author(): ?User
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public static function scopePublished(QueryBuilder $q): QueryBuilder
    {
        return $q->where('status', ArticleStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', Date::now());
    }

    /** The body as safe HTML: Markdown with raw HTML stripped and unsafe links removed. */
    public function renderedBody(): string
    {
        return Markdown::toHtml((string) $this->body);
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags((string) $this->body)) / 200));
    }

    protected function saving(): void
    {
        $this->fillSlug('title');
    }
}
