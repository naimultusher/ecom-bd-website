<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'sku',
        'title',
        'attributes',
        'regular_price',
        'sale_price',
        'stock_quantity',
        'weight_kg',
        'image',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'attributes' => 'array',
            'regular_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'weight_kg' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getEffectivePriceAttribute(): float
    {
        if ($this->sale_price !== null && (float) $this->sale_price > 0 && (float) $this->sale_price < (float) $this->regular_price) {
            return (float) $this->sale_price;
        }

        return (float) $this->regular_price;
    }
}
