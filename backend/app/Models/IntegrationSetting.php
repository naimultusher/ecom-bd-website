<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class IntegrationSetting extends Model
{
    protected $fillable = [
        'key',
        'group',
        'label',
        'is_enabled',
        'is_default',
        'mode',
        'credentials',
        'public_config',
        'settings',
        'sort_order',
    ];

    protected $hidden = [
        'credentials',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'is_default' => 'boolean',
            'credentials' => 'encrypted:array',
            'public_config' => 'array',
            'settings' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('store_public_config'));
        static::deleted(fn () => Cache::forget('store_public_config'));
    }

    public function scopeEnabled($query)
    {
        return $query->where('is_enabled', true);
    }

    public function scopeGroup($query, string $group)
    {
        return $query->where('group', $group);
    }
}
