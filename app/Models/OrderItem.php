<?php

namespace App\Models;

use App\Core\Model;

class OrderItem extends Model
{
    protected static string $table = 'order_items';

    protected static array $fillable = ['order_id', 'product_id', 'product_name', 'unit_price', 'quantity', 'line_total'];

    protected static array $casts = ['order_id' => 'int', 'product_id' => 'int', 'unit_price' => 'decimal', 'line_total' => 'decimal', 'quantity' => 'int'];

    public function order(): ?Order
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function product(): ?Product
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
