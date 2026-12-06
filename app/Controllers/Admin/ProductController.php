<?php

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Enums\ProductAvailability;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\AuditLogger;
use App\Services\ImageUploader;

class ProductController
{
    public function __construct(private ImageUploader $images, private AuditLogger $audit) {}

    public function index(Request $request): string
    {
        $archived = $request->boolean('archived');
        $q = mb_substr($request->string('q'), 0, 100);
        $category = $request->integer('category') ?: null;
        $products = Product::query()
            ->when($archived, fn ($query) => $query->onlyTrashed())
            ->when($category, fn ($query) => $query->where('product_category_id', $category))
            ->search($q ?: null)
            ->orderBy('name')->paginate(25);

        return view('admin/products/index', [
            'products' => $products, 'archived' => $archived, 'q' => $q, 'category' => $category,
            'categories' => ProductCategory::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create(): string
    {
        return view('admin/products/form', [
            'product' => new Product(['availability_status' => ProductAvailability::Available, 'is_purchasable' => true, 'is_published' => true]),
            'categories' => ProductCategory::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(Request $request): Response
    {
        $data = $this->validated($request);
        $product = new Product($data);
        $product->image_path = $this->images->fromRequest($request, null, 'products');
        $product->save();
        $this->audit->log('product.created', $product, ['name' => $product->name]);

        return redirect_route('admin.products.index')->with('success', $product->is_published
            ? "Product \"{$product->name}\" created and published on the website."
            : "Product \"{$product->name}\" saved as a draft. Tick \"Published in the catalogue\" to show it on the website.");
    }

    public function edit(Request $request, string $product): string
    {
        return view('admin/products/form', ['product' => Product::findOrFail($product), 'categories' => ProductCategory::query()->orderBy('name')->pluck('name', 'id')]);
    }

    public function update(Request $request, string $product): Response
    {
        $product = Product::findOrFail($product);
        $data = $this->validated($request, $product);
        $product->fill($data);
        $product->image_path = $this->images->fromRequest($request, $product->image_path, 'products');
        $product->save();
        $this->audit->log('product.updated', $product, ['name' => $product->name, 'published' => $product->is_published]);

        return redirect_route('admin.products.index')->with('success', $product->is_published
            ? "Product \"{$product->name}\" saved and shown on the website."
            : "Product \"{$product->name}\" saved as a draft (not on the website).");
    }

    public function destroy(Request $request, string $product): Response
    {
        $product = Product::findOrFail($product);
        $product->is_published = false;
        $product->save();
        $product->delete();
        $this->audit->log('product.archived', $product, ['name' => $product->name]);

        return redirect_route('admin.products.index')->with('success', "Product \"{$product->name}\" archived.");
    }

    public function restore(Request $request, string $product): Response
    {
        $product = Product::query()->withTrashed()->findOrFail($product);
        $product->restore();
        $this->audit->log('product.restored', $product);

        return redirect_route('admin.products.index')->with('success', "Product \"{$product->name}\" restored as a draft.");
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = validate($request, [
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:170', 'alpha_dash', 'unique:innes_products,slug,'.($product?->id ?? 'NULL')],
            'product_category_id' => ['required', 'integer', 'exists:product_categories,id'],
            'brand' => ['nullable', 'string', 'max:120'],
            'short_description' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:10000'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'availability_status' => ['required', 'enum:'.ProductAvailability::class],
            'is_purchasable' => ['boolean'],
            'stock_quantity' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_published' => ['boolean'],
            ...ImageUploader::fieldRules(),
        ], ImageUploader::uploadMessages($request, 'image'));
        unset($data['image'], $data['image_media_id'], $data['remove_image']);
        $data['is_published'] = $request->boolean('is_published');
        $data['is_purchasable'] = $request->boolean('is_purchasable');
        if ($data['is_purchasable'] && ! ((float) ($data['price'] ?? 0) > 0)) {
            throw ValidationException::withMessages(['price' => 'Enter a price to sell this product online.']);
        }

        return $data;
    }
}
