<?php

namespace App\Controllers\Public;

use App\Core\QueryBuilder;
use App\Core\Request;
use App\Enums\ArticleStatus;
use App\Models\ArticleCategory;
use App\Models\HealthArticle;

class ArticleController
{
    public function index(Request $request): string
    {
        // Only categories that have at least one published article.
        $categories = ArticleCategory::query()
            ->whereRaw(
                'EXISTS (SELECT 1 FROM health_articles ha WHERE ha.article_category_id = article_categories.id AND ha.status = ? AND ha.published_at IS NOT NULL AND ha.published_at <= ? AND ha.deleted_at IS NULL)',
                [ArticleStatus::Published->value, now()->format('Y-m-d H:i:s')]
            )
            ->orderBy('name')->get();
        $slug = $request->string('category');
        $category = null;
        foreach ($categories as $c) {
            if ($slug !== '' && $c->slug === $slug) {
                $category = $c;
            }
        }

        $articles = HealthArticle::query()->published()
            ->when($category, fn (QueryBuilder $q) => $q->where('article_category_id', $category->id))
            ->latest('published_at')
            ->paginate(9);

        return view('public/articles/index', compact('articles', 'categories', 'category'));
    }

    public function show(Request $request, string $slug): string
    {
        $article = HealthArticle::query()->published()->where('slug', $slug)->firstOrFail();
        $more = HealthArticle::query()->published()->where('id', '!=', $article->id)->latest('published_at')->limit(3)->get();

        return view('public/articles/show', compact('article', 'more'));
    }
}
