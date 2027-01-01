<?php

namespace App\Models;

use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncompleteOrder extends Model
{
    protected $fillable = [
        'session_id',
        'customer_name',
        'customer_phone',
        'district_id',
        'thana_id',
        'shipping_address',
        'cart_items',
        'estimated_total',
        'coupon_code',
        'customer_ip',
        'status',
        'converted_order_id',
        'follow_up_note',
    ];

    protected function casts(): array
    {
        return [
            'cart_items' => 'array',
            'estimated_total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (IncompleteOrder $record) {
            if ($record->customer_phone) {
                $record->customer_phone = PhoneNormalizer::normalize($record->customer_phone);
            }
        });
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function thana(): BelongsTo
    {
        return $this->belongsTo(Thana::class);
    }

    public function convertedOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'converted_order_id');
    }
}
