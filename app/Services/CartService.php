<?php

namespace App\Services;

use App\Models\Product;

/**
 * Shopping cart kept in the visitor's session: only product ids and quantities are
 * stored. Prices are always read fresh from the database.
 */
class CartService
{
    private const KEY = 'cart.items';

    /** @return array<int,int> product id => quantity */
    public function raw(): array
    {
        $items = [];
        foreach ((array) session()->get(self::KEY, []) as $id => $q) {
            if ((int) $q > 0) {
                $items[(int) $id] = (int) $q;
            }
        }

        return $items;
    }

    public function count(): int
    {
        return array_sum($this->raw());
    }

    public function set(Product $product, int $quantity): int
    {
        $items = $this->raw();
        $quantity = max(0, min($quantity, $product->maxOrderQuantity()));
        if ($quantity === 0) {
            unset($items[$product->id]);
        } else {
            $items[$product->id] = $quantity;
        }
        session()->put(self::KEY, $items);

        return $quantity;
    }

    public function add(Product $product, int $quantity = 1): int
    {
        return $this->set($product, ($this->raw()[$product->id] ?? 0) + $quantity);
    }

    public function remove(int $productId): void
    {
        $items = $this->raw();
        unset($items[$productId]);
        session()->put(self::KEY, $items);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    /**
     * Cart lines with current prices. Products that can no longer be bought are dropped
     * and quantities are reduced to what is in stock.
     *
     * @return list<array{product: Product, quantity: int, line_total: float}>
     */
    public function lines(): array
    {
        $raw = $this->raw();
        if (! $raw) {
            return [];
        }
        $products = [];
        foreach (Product::query()->whereIn('id', array_keys($raw))->get() as $p) {
            $products[$p->id] = $p;
        }
        $lines = [];
        $changed = false;
        foreach ($raw as $id => $qty) {
            $product = $products[$id] ?? null;
            if (! $product || ! $product->canBeBought()) {
                $changed = true;

                continue;
            }
            $quantity = min($qty, $product->maxOrderQuantity());
            $changed = $changed || $quantity !== $qty;
            $lines[] = ['product' => $product, 'quantity' => $quantity, 'line_total' => round((float) $product->price * $quantity, 2)];
        }
        if ($changed) {
            $items = [];
            foreach ($lines as $l) {
                $items[$l['product']->id] = $l['quantity'];
            }
            session()->put(self::KEY, $items);
        }

        return $lines;
    }

    /** @param list<array{line_total: float}>|null $lines */
    public function subtotal(?array $lines = null): float
    {
        return round(array_sum(array_column($lines ?? $this->lines(), 'line_total')), 2);
    }
}
