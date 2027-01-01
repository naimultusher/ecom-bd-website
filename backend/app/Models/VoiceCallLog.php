<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoiceCallLog extends Model
{
    protected $fillable = [
        'order_id',
        'phone',
        'provider',
        'call_sid',
        'dtmf_digit',
        'status',
        'duration_seconds',
        'recording_url',
        'webhook_payload',
    ];

    protected function casts(): array
    {
        return [
            'webhook_payload' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
