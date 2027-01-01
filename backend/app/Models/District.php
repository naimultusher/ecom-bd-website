<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class District extends Model
{
    protected $fillable = [
        'name',
        'bn_name',
        'division',
        'zone',
        'delivery_charge',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'delivery_charge' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function thanas(): HasMany
    {
        return $this->hasMany(Thana::class);
    }
}
