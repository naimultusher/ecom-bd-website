<?php

namespace App\Models;

use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockedContact extends Model
{
    protected $fillable = [
        'type',
        'value',
        'reason',
        'blocked_by',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (BlockedContact $record) {
            if ($record->type === 'phone') {
                $record->value = PhoneNormalizer::normalize($record->value) ?? $record->value;
            }
        });
    }

    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    public static function isBlocked(?string $phone, ?string $ip): bool
    {
        $normalized = PhoneNormalizer::normalize($phone);

        return self::where('is_active', true)
            ->where(function ($query) use ($normalized, $ip) {
                if ($normalized) {
                    $query->orWhere(fn ($q) => $q->where('type', 'phone')->where('value', $normalized));
                }
                if ($ip) {
                    $query->orWhere(fn ($q) => $q->where('type', 'ip')->where('value', $ip));
                }
            })
            ->exists();
    }
}
