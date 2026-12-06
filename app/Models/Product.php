<?php

namespace App\Models;

use App\Core\Model;
use App\Core\QueryBuilder;
use App\Enums\ProductAvailability;
use App\Models\Concerns\HasSlug;
use App\Services\PaystackClient;
use App\Services\ShopService;

class Product extends Model
{
    use HasSlug;

    protected static string $table = 'innes_products';

    protected static bool $softDeletes = true;

    protected static array $fillable = ['product_category_id', 'name', 'slug', 'brand', 'short_description', 'description', 'image_path', 'price', 'availability_status', 'is_published', 'is_purchasable', 'stock_quantity'];

    protected static array $casts = [
        'product_category_id' => 'int',
        'is_published' => 'bool',
        'is_purchasable' => 'bool',
        'stock_quantity' => 'int',
        'price' => 'decimal',
        'availability_status' => ProductAvailability::class,
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function category(): ?ProductCategory
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function enquiries(): QueryBuilder
    {
        return $this->hasMany(Enquiry::class, 'product_id');
    }

    /** Published products in an active category. */
    public static function scopePublished(QueryBuilder $q): QueryBuilder
    {
        return $q->where('innes_products.is_published', 1)
            ->whereRaw('EXISTS (SELECT 1 FROM product_categories pc WHERE pc.id = innes_products.product_category_id AND pc.is_active = 1)');
    }

    public static function scopeSearch(QueryBuilder $q, ?string $term): QueryBuilder
    {
        if (! $term) {
            return $q;
        }
        $like = '%'.$term.'%';

        return $q->where(fn (QueryBuilder $w) => $w->whereLike('name', $like)
            ->orWhereLike('brand', $like)
            ->orWhereLike('short_description', $like));
    }

    /** Can be added to the cart: shop on, sold online, priced, published and in stock. */
    public function canBeBought(): bool
    {
        return app(ShopService::class)->enabled()
            && $this->is_purchasable && $this->is_published && ! $this->trashed()
            && (float) $this->price > 0
            && $this->availability_status !== ProductAvailability::Unavailable
            && ($this->stock_quantity === null || $this->stock_quantity > 0);
    }

    /**
     * Plain-language reasons why this product cannot be bought online right now (empty = it can).
     *
     * @return list<string>
     */
    public function purchaseBlockers(): array
    {
        $reasons = [];
        if (! config('innes.features.shop')) {
            $reasons[] = 'The shop is switched off (FEATURE_SHOP=false in .env).';
        }
        if (! app(PaystackClient::class)->configured()) {
            $reasons[] = 'Paystack is not set up: add PAYSTACK_SECRET_KEY to .env.';
        }
        if (! $this->is_purchasable) {
            $reasons[] = '"Sell online" is not ticked.';
        }
        if (! $this->is_published) {
            $reasons[] = 'The product is not published.';
        }
        if (! ((float) $this->price > 0)) {
            $reasons[] = 'It has no price.';
        }
        if ($this->availability_status === ProductAvailability::Unavailable) {
            $reasons[] = 'Its availability label is "Unavailable".';
        }
        if ($this->stock_quantity !== null && $this->stock_quantity <= 0) {
            $reasons[] = 'Stock available online is 0.';
        }

        return $reasons;
    }

    /** Largest quantity one customer can put in the cart. */
    public function maxOrderQuantity(): int
    {
        return min(10, $this->stock_quantity ?? 10);
    }

    protected function saving(): void
    {
        $this->fillSlug('name');
    }
}
