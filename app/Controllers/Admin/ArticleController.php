<?php

namespace App\Controllers\Admin;

use App\Core\Date;
use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Enums\ArticleStatus;
use App\Models\ArticleCategory;
use App\Models\HealthArticle;
use App\Services\AuditLogger;
use App\Services\ImageUploader;

class ArticleController
{
    public function __construct(private ImageUploader $images, private AuditLogger $audit) {}

    public function index(Request $request): string
    {
        $status = $request->string('status');
        $statuses = array_map(fn ($s) => $s->value, ArticleStatus::cases());
        $articles = HealthArticle::query()
            ->when($status === 'trashed', fn ($q) => $q->onlyTrashed())
            ->when(in_array($status, $statuses, true), fn ($q) => $q->where('status', $status))
            ->latest('updated_at')->paginate(25);

        $counts = [];
        foreach (DB::select('SELECT article_category_id, COUNT(*) AS total FROM health_articles WHERE deleted_at IS NULL AND article_category_id IS NOT NULL GROUP BY article_category_id') as $row) {
            $counts[(int) $row->article_category_id] = (int) $row->total;
        }

        return view('admin/articles/index', [
            'articles' => $articles, 'status' => $status,
            'categories' => ArticleCategory::query()->orderBy('name')->get(),
            'counts' => $counts,
        ]);
    }

    public function create(): string
    {
        $article = new HealthArticle();
        $article->status = ArticleStatus::Draft;

        return view('admin/articles/form', ['article' => $article, 'categories' => ArticleCategory::query()->orderBy('name')->pluck('name', 'id')]);
    }

    public function store(Request $request): Response
    {
        $data = $this->validated($request);
        $article = new HealthArticle($data);
        $article->author_id = auth_user()->id;
        $this->applyStatus($article, $data);
        $article->featured_image_path = $this->images->fromRequest($request, null, 'articles');
        $article->save();
        $this->audit->log('article.created', $article, ['title' => $article->title, 'status' => $article->status->value]);

        return redirect_route('admin.articles.edit', $article->id)->with('success', 'Article saved.');
    }

    /** Staff preview – renders drafts with the public template, never publicly reachable. */
    public function show(Request $request, string $article): string
    {
        return view('admin/articles/preview', ['article' => HealthArticle::findOrFail($article)]);
    }

    public function edit(Request $request, string $article): string
    {
        return view('admin/articles/form', ['article' => HealthArticle::findOrFail($article), 'categories' => ArticleCategory::query()->orderBy('name')->pluck('name', 'id')]);
    }

    public function update(Request $request, string $article): Response
    {
        $article = HealthArticle::findOrFail($article);
        $data = $this->validated($request, $article);
        $article->fill($data);
        $this->applyStatus($article, $data);
        $article->featured_image_path = $this->images->fromRequest($request, $article->featured_image_path, 'articles');
        $article->save();
        $this->audit->log('article.updated', $article, ['title' => $article->title, 'status' => $article->status->value]);

        return redirect_route('admin.articles.edit', $article->id)->with('success', 'Article saved.');
    }

    public function destroy(Request $request, string $article): Response
    {
        $article = HealthArticle::findOrFail($article);
        $article->status = ArticleStatus::Archived;
        $article->save();
        $article->delete();
        $this->audit->log('article.deleted', $article, ['title' => $article->title]);

        return redirect_route('admin.articles.index')->with('success', 'Article moved to the bin.');
    }

    public function restore(Request $request, string $article): Response
    {
        $article = HealthArticle::query()->withTrashed()->findOrFail($article);
        $article->restore();
        $article->status = ArticleStatus::Draft;
        $article->save();
        $this->audit->log('article.restored', $article);

        return redirect_route('admin.articles.edit', $article->id)->with('success', 'Article restored as a draft.');
    }

    private function applyStatus(HealthArticle $article, array $data): void
    {
        $article->status = ArticleStatus::from($data['status']);
        if ($article->status === ArticleStatus::Published) {
            $article->published_at = ! empty($data['published_at']) ? Date::parse($data['published_at']) : ($article->published_at ?? Date::now());
        }
    }

    private function validated(Request $request, ?HealthArticle $article = null): array
    {
        $data = validate($request, [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', 'alpha_dash', 'unique:health_articles,slug,'.($article?->id ?? 'NULL')],
            'article_category_id' => ['nullable', 'integer', 'exists:article_categories,id'],
            'excerpt' => ['nullable', 'string', 'max:400'],
            'body' => ['required', 'string', 'max:100000'],
            'author_display_name' => ['nullable', 'string', 'max:150'],
            'status' => ['required', 'enum:'.ArticleStatus::class],
            'published_at' => ['nullable', 'date'],
            ...ImageUploader::fieldRules(),
        ], ImageUploader::uploadMessages($request, 'image'));
        unset($data['image'], $data['image_media_id'], $data['remove_image']);

        return $data;
    }
}
