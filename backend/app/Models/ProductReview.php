<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductReview extends Model
{
    protected $fillable = [
        'product_id',
        'user_id',
        'customer_name',
        'customer_phone',
        'rating',
        'title',
        'comment',
        'photos',
        'is_verified_buyer',
        'is_approved',
    ];

    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'is_verified_buyer' => 'boolean',
            'is_approved' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn (ProductReview $review) => $review->product?->recalculateRating());
        static::deleted(fn (ProductReview $review) => $review->product?->recalculateRating());
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
