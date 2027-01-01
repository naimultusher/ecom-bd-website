<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class EmiBank extends Model
{
    protected $fillable = [
        'name',
        'logo',
        'min_amount',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'min_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('emi_banks_public'));
        static::deleted(fn () => Cache::forget('emi_banks_public'));
    }

    public function plans(): HasMany
    {
        return $this->hasMany(EmiPlan::class)->orderBy('months');
    }
}
