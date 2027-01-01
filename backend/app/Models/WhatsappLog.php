<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappLog extends Model
{
    protected $fillable = [
        'order_id',
        'recipient_phone',
        'message_body',
        'provider_message_id',
        'status',
        'provider_response',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
