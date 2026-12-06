<?php

namespace App\Controllers\Public;

use App\Core\DB;
use App\Core\QueryBuilder;
use App\Core\Request;
use App\Models\Product;
use App\Models\ProductCategory;

class ProductController
{
    public function index(Request $request): string
    {
        $counts = [];
        foreach (DB::table('innes_products')->selectRaw('product_category_id, COUNT(*) AS total')->where('is_published', 1)->whereNull('deleted_at')->groupBy('product_category_id')->get() as $row) {
            $counts[(int) $row->product_category_id] = (int) $row->total;
        }
        $categories = ProductCategory::query()->active()->orderBy('display_order')->orderBy('name')->get();
        $slug = $request->string('category');
        $category = null;
        foreach ($categories as $c) {
            $c->setRelation('products_count', $counts[(int) $c->id] ?? 0);
            if ($slug !== '' && $c->slug === $slug) {
                $category = $c;
            }
        }
        $q = $request->string('q');

        $products = Product::query()->published()
            ->when($category, fn (QueryBuilder $query) => $query->where('product_category_id', $category->id))
            ->search($q !== '' ? $q : null)
            ->orderBy('name')
            ->paginate(3);

        return view('public/products/index', compact('products', 'categories', 'category', 'q'));
    }

    public function show(Request $request, string $slug): string
    {
        $product = Product::query()->published()->where('slug', $slug)->firstOrFail();
        // Pictures for the auto-scrolling strip under the product: every other published product.
        $others = Product::query()->published()->where('id', '!=', $product->id)->orderBy('name')->limit(20)->get();

        return view('public/products/show', compact('product', 'others'));
    }
}
