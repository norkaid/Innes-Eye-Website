<?php

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Models\ArticleCategory;
use App\Services\AuditLogger;

class ArticleCategoryController
{
    public function __construct(private AuditLogger $audit) {}

    public function index(): Response
    {
        return redirect_route('admin.articles.index');
    }

    public function store(Request $request): Response
    {
        $data = validate($request, ['name' => ['required', 'string', 'max:120', 'unique:article_categories,name']]);
        $category = ArticleCategory::create($data);
        $this->audit->log('article_category.created', $category, ['name' => $category->name]);

        return back()->with('success', 'Category added.');
    }

    public function update(Request $request, string $articleCategory): Response
    {
        $articleCategory = ArticleCategory::findOrFail($articleCategory);
        $data = validate($request, ['name' => ['required', 'string', 'max:120', 'unique:article_categories,name,'.$articleCategory->id]]);
        $articleCategory->update($data);

        return back()->with('success', 'Category renamed.');
    }

    public function destroy(Request $request, string $articleCategory): Response
    {
        $articleCategory = ArticleCategory::findOrFail($articleCategory);
        // Articles keep existing; their category is cleared by the foreign key (ON DELETE SET NULL).
        $articleCategory->delete();
        $this->audit->log('article_category.deleted', $articleCategory, ['name' => $articleCategory->name]);

        return back()->with('success', 'Category deleted.');
    }
}
