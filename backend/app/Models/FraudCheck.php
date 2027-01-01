<?php

namespace App\Models;

use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Model;

class FraudCheck extends Model
{
    protected $fillable = [
        'phone',
        'provider',
        'total_parcels',
        'success_parcels',
        'cancel_parcels',
        'success_rate',
        'risk_level',
        'is_fake',
        'courier_breakdown',
        'raw_response',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'success_rate' => 'decimal:2',
            'is_fake' => 'boolean',
            'courier_breakdown' => 'array',
            'raw_response' => 'array',
            'checked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (FraudCheck $record) {
            if ($record->phone) {
                $record->phone = PhoneNormalizer::normalize($record->phone) ?? $record->phone;
            }
        });
    }

    public function getBadgeLabelAttribute(): string
    {
        if ($this->is_fake || $this->risk_level === 'high') {
            return "FAKE / High Risk ({$this->success_rate}%)";
        }
        if ($this->risk_level === 'medium') {
            return "Medium Risk ({$this->success_rate}%)";
        }
        if ($this->risk_level === 'low') {
            return "Safe ({$this->success_rate}%)";
        }

        return 'Unchecked';
    }
}
