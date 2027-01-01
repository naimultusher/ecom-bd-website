<?php

namespace App\Models;

use App\Models\Traits\HasSeoMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasSeoMeta, SoftDeletes;

    protected $fillable = [
        'category_id',
        'brand_id',
        'name',
        'slug',
        'sku',
        'short_description',
        'description',
        'specifications',
        'warranty_info',
        'delivery_note',
        'regular_price',
        'sale_price',
        'cost_price',
        'stock_quantity',
        'low_stock_threshold',
        'weight_kg',
        'thumbnail',
        'search_keywords',
        'has_variants',
        'is_featured',
        'is_exclusive',
        'is_trending',
        'is_pre_order',
        'is_emi_available',
        'is_active',
        'view_count',
        'sold_count',
        'rating_avg',
        'review_count',
    ];

    protected function casts(): array
    {
        return [
            'specifications' => 'array',
            'regular_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'weight_kg' => 'decimal:3',
            'has_variants' => 'boolean',
            'is_featured' => 'boolean',
            'is_exclusive' => 'boolean',
            'is_trending' => 'boolean',
            'is_pre_order' => 'boolean',
            'is_emi_available' => 'boolean',
            'is_active' => 'boolean',
            'rating_avg' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_product');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class, 'product_attribute_value');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ProductQuestion::class)->latest();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)->latest();
    }

    public function getEffectivePriceAttribute(): float
    {
        if ($this->sale_price !== null && (float) $this->sale_price > 0 && (float) $this->sale_price < (float) $this->regular_price) {
            return (float) $this->sale_price;
        }

        return (float) $this->regular_price;
    }

    public function getDiscountAmountAttribute(): float
    {
        return max(0.0, (float) $this->regular_price - $this->effective_price);
    }

    public function getInStockAttribute(): bool
    {
        if ($this->has_variants) {
            return $this->variants()->where('is_active', true)->where('stock_quantity', '>', 0)->exists();
        }

        return $this->stock_quantity > 0;
    }

    public function recalculateRating(): void
    {
        $approved = $this->reviews()->where('is_approved', true);
        $this->update([
            'rating_avg' => round((float) $approved->avg('rating'), 2),
            'review_count' => $approved->count(),
        ]);
    }
}
