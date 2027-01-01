<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Thana extends Model
{
    protected $fillable = [
        'district_id',
        'name',
        'bn_name',
        'delivery_charge_override',
        'zone_override',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'delivery_charge_override' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function getEffectiveDeliveryChargeAttribute(): float
    {
        if ($this->delivery_charge_override !== null) {
            return (float) $this->delivery_charge_override;
        }

        return (float) ($this->district?->delivery_charge ?? 130.00);
    }

    public function getEffectiveZoneAttribute(): string
    {
        return $this->zone_override ?? ($this->district?->zone ?? 'outside_dhaka');
    }
}
