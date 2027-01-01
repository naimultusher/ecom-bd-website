<?php

namespace App\Models;

use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Wishlist extends Model
{
    protected $fillable = [
        'session_id',
        'user_id',
        'product_id',
        'customer_name',
        'customer_phone',
        'note',
        'is_contacted',
        'contacted_at',
    ];

    protected function casts(): array
    {
        return [
            'is_contacted' => 'boolean',
            'contacted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Wishlist $record) {
            if ($record->customer_phone) {
                $record->customer_phone = PhoneNormalizer::normalize($record->customer_phone);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
