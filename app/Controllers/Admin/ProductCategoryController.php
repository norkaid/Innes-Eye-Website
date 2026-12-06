<?php

namespace App\Controllers\Admin;

use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\AuditLogger;

class ProductCategoryController
{
    public function __construct(private AuditLogger $audit) {}

    public function index(): string
    {
        $counts = [];
        foreach (DB::select('SELECT product_category_id, COUNT(*) AS total FROM innes_products WHERE deleted_at IS NULL GROUP BY product_category_id') as $row) {
            $counts[(int) $row->product_category_id] = (int) $row->total;
        }

        return view('admin/categories/index', ['categories' => ProductCategory::query()->orderBy('display_order')->orderBy('name')->get(), 'counts' => $counts]);
    }

    public function create(): string
    {
        return view('admin/categories/form', ['category' => new ProductCategory(['is_active' => true])]);
    }

    public function store(Request $request): Response
    {
        $category = ProductCategory::create($this->validated($request));
        $this->audit->log('category.created', $category, ['name' => $category->name]);

        return redirect_route('admin.categories.index')->with('success', "Category \"{$category->name}\" created.");
    }

    public function edit(Request $request, string $category): string
    {
        return view('admin/categories/form', ['category' => ProductCategory::findOrFail($category)]);
    }

    public function update(Request $request, string $category): Response
    {
        $category = ProductCategory::findOrFail($category);
        $category->update($this->validated($request, $category));
        $this->audit->log('category.updated', $category, ['name' => $category->name]);

        return redirect_route('admin.categories.index')->with('success', "Category \"{$category->name}\" saved.");
    }

    public function destroy(Request $request, string $category): Response
    {
        $category = ProductCategory::findOrFail($category);
        if (Product::query()->withTrashed()->where('product_category_id', $category->id)->exists()) {
            return back()->with('error', 'This category still contains products. Move or archive them, or mark the category inactive instead.');
        }
        $category->delete();
        $this->audit->log('category.deleted', $category, ['name' => $category->name]);

        return redirect_route('admin.categories.index')->with('success', 'Category deleted.');
    }

    private function validated(Request $request, ?ProductCategory $category = null): array
    {
        $data = validate($request, [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'alpha_dash', 'unique:product_categories,slug,'.($category?->id ?? 'NULL')],
            'description' => ['nullable', 'string', 'max:2000'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['display_order'] ??= 0;

        return $data;
    }
}
