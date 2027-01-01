<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class EmiPlan extends Model
{
    protected $fillable = [
        'emi_bank_id',
        'months',
        'interest_rate',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'interest_rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('emi_banks_public'));
        static::deleted(fn () => Cache::forget('emi_banks_public'));
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(EmiBank::class, 'emi_bank_id');
    }
}
